<?php

namespace App\Jobs;

use App\Learning\FixtureCoach;
use App\Learning\Practice;
use App\Learning\Review;
use App\Models\Attempt;
use App\Models\Recording;
use App\Models\User;
use App\Operations\Budget;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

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
            $item = Practice::item($a->task, $a->phase);
            $text = $a->response ?? '';
            if (in_array($a->skill, ['speaking', 'writing'], true) && ! $user->settings()['ai']) {
                Budget::end($a->id, false);
                $a->update(['state' => 'failed']);

                return;
            }
            if ($a->skill === 'speaking') {
                $rec = $a->recording_id ? Recording::where('user_id', $a->user_id)->whereKey($a->recording_id)->first() : null;
                if (! $rec || $rec->expires_at?->isPast() || ! $user->settings()['microphone']) {
                    Budget::end($a->id, false);
                    $a->update(['state' => 'failed']);

                    return;
                }
                $provided = $text !== '';
                if (! $provided) {
                    $text = FixtureCoach::transcript($rec->fingerprint) ?? '';
                }
            }
            $feedback = isset($item['options']) ? Practice::comprehension($item, $text) : FixtureCoach::coach($text, $item['transfer']);
            if ($a->skill === 'speaking') {
                $feedback['transcript'] = $text ?: null;
                $feedback['transcript_source'] = $provided ? 'learner-entered' : ($text ? 'synthetic audio fixture' : 'unavailable');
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
