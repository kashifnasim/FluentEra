<?php

namespace App\Jobs;

use App\Learning\FixtureCoach;
use App\Learning\LearningProvider;
use App\Learning\Practice;
use App\Learning\Review;
use App\Models\Attempt;
use App\Models\Recording;
use App\Models\ReviewItem;
use App\Models\User;
use App\Operations\Budget;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class CoachAttempt implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 15;

    public function __construct(public string $attemptId) {}

    public function handle(): void
    {
        DB::transaction(function () {
            $a = Attempt::whereKey($this->attemptId)->lockForUpdate()->first();
            if (! $a || $a->state !== 'queued') {
                return;
            }
            $user = User::find($a->user_id);
            if (! $user) {
                return;
            }
            $item = Practice::item($a->task, $a->phase, $user);
            $text = $a->response ?? '';
            if (in_array($a->skill, ['speaking', 'writing'], true) && (! $user->settings()['ai'] || $a->learning_provider !== config('learning.provider'))) {
                Budget::end($a->id, false);
                $a->update(['state' => 'failed']);

                return;
            }
            if ($a->skill === 'speaking') {
                $source = 'learner-entered';
                if (($a->speech !== null || $a->recording_id !== null) && ! $user->settings()['microphone']) {
                    Budget::end($a->id, false);
                    $a->update(['state' => 'failed']);

                    return;
                }
                if ($text === '' && $a->speech) {
                    $text = $a->speech['transcript'];
                    $source = 'on-device recognition';
                } elseif ($text === '' && $a->recording_id) {
                    // Only pre-revision jobs can reach this compatibility path.
                    try {
                        $rec = Recording::available($user->id, $a->recording_id);
                    } catch (ModelNotFoundException) {
                        Budget::end($a->id, false);
                        $a->update(['state' => 'failed']);

                        return;
                    }
                    $text = FixtureCoach::legacyFixtureTranscript($rec->fingerprint) ?? '';
                    $source = $text ? 'synthetic audio fixture' : 'unavailable';
                }
            }
            $original = $a->parent_id ? Attempt::where('user_id', $user->id)->where('task', $a->task)->findOrFail($a->parent_id) : null;
            if (isset($item['options'])) {
                $feedback = Practice::comprehension($item, $text);
            } else {
                try {
                    $observations = array_intersect_key($a->speech ?? [], array_flip(['duration', 'speakingSeconds', 'pauseDurations', 'longestPause', 'wpm']));
                    $framework = $a->skill === 'speaking' && str_contains($item['descriptor'], ' · ') ? $item['descriptor'] : null;
                    $raw = app(LearningProvider::class)->coach($user, "$a->id/$a->runs", $text, [
                        'skill' => $a->skill, 'task' => $a->prompt, 'target_ability' => $item['descriptor'], 'practice_level' => $item['level'] ?? null,
                        'phase' => $a->phase, 'response_source' => $source ?? 'learner-entered',
                        'practice_focus' => $original && $original->learning_provider === $a->learning_provider && empty($original->feedback['transcript_flagged_at'])
                            ? $original->feedback['retry_prompt'] : null,
                        'goal' => $user->settings()['goal'], 'transfer' => $item['transfer'], 'framework' => $framework, 'timing' => $observations,
                        'recurring_patterns' => ReviewItem::where('user_id', $user->id)->whereNull('withdrawn_at')->get()->filter(fn ($r) => count($r->sources) > 1)->pluck('pattern')->take(5)->values()->all(),
                    ]);
                    if (strlen($raw) > 32768) {
                        throw new \UnexpectedValueException('Output exceeds limit.');
                    }
                    $payload = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
                    if (! is_array($payload)) {
                        throw new \UnexpectedValueException('Invalid response.');
                    }
                    $feedback = FixtureCoach::validate($payload, $text);
                } catch (\JsonException|\UnexpectedValueException|HttpExceptionInterface $error) {
                    Budget::end($a->id, false);
                    $a->update(['state' => 'failed']);

                    return;
                }
            }
            if ($original) {
                $feedback['transfer_prompt'] = $original->feedback['transfer_prompt'];
            }
            if ($a->skill === 'speaking') {
                $feedback['transcript'] = $text ?: null;
                $feedback['transcript_source'] = $source;
                $feedback['evidence_limitations'][] = 'Only language content can be discussed from a transcript.';
                if ($text === '') {
                    $feedback['evidence_limitations'][] = 'This recording has no fixture transcript. Enter your own transcript on retry for language feedback.';
                }
            }
            Budget::end($a->id, true);
            Review::remember($user, $a, $feedback);
            $a->update(['feedback' => $feedback, 'state' => 'completed']);
        });
    }

    public function failed(?\Throwable $error): void
    {
        DB::transaction(function () {
            if (Attempt::whereKey($this->attemptId)->where('state', 'queued')->update(['state' => 'failed'])) {
                Budget::end($this->attemptId, false);
            }
        });
    }
}
