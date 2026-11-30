<?php

namespace App\Http\Controllers;

use App\Jobs\CoachAttempt;
use App\Learning\Bank;
use App\Learning\DeviceSpeech;
use App\Learning\Practice;
use App\Learning\Review;
use App\Models\Attempt;
use App\Models\DailyPlan;
use App\Models\Recording;
use App\Models\User;
use App\Operations\Budget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Attempts
{
    public static function view(Attempt $a): array
    {
        return $a->only(['id', 'task', 'skill', 'phase', 'parent_id', 'state', 'prompt', 'bank_version', 'speech', 'recording_id', 'response', 'feedback', 'created_at']);
    }

    public function store(Request $r)
    {
        $v = $r->validate(['request_id' => 'required|uuid', 'task' => 'required|string|max:128', 'recording_id' => 'nullable|uuid', 'answer' => 'nullable|string|max:3000', 'phase' => 'required|in:initial,retry,transfer', 'parent_id' => 'nullable|uuid', 'plan_id' => 'nullable|uuid']);

        $speech = DeviceSpeech::read($r->input('speech'));
        abort_if($r->hasFile('audio') || $r->has('audio'), 422);

        return DB::transaction(function () use ($r, $v, $speech) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $previous = Attempt::where('user_id', $user->id)->where('request_id', $v['request_id'])->first();
            if ($previous) {
                abort_unless(DeviceSpeech::same($previous->speech, $speech) && $previous->task === $v['task'] && $previous->phase === $v['phase'] && ($previous->response ?? '') === ($v['answer'] ?? '') && $previous->recording_id === ($v['recording_id'] ?? null) && $previous->parent_id === ($v['parent_id'] ?? null) && $previous->plan_id === ($v['plan_id'] ?? null), 409, 'This request ID belongs to a different response.');

                return self::view($previous);
            }
            $item = Practice::item($v['task'], $v['phase'], $user);
            $skill = $item['skill'];
            abort_if($skill !== 'speaking' && ($speech !== null || isset($v['recording_id'])), 422);
            $parent = null;
            abort_unless($user->settings()['adult'], 403);
            if (in_array($skill, ['writing', 'speaking'], true)) {
                abort_unless($user->settings()['ai'], 403, 'Enable response processing in learning preferences.');
            }
            if ($v['phase'] !== 'initial') {
                $parent = Attempt::where('user_id', $user->id)->where('task', $v['task'])->where('state', 'completed')->findOrFail($v['parent_id'] ?? '');
                abort_unless($parent->phase === 'initial', 422, 'Choose the original sample.');
            }
            if ($skill === 'speaking') {
                if ($speech !== null || isset($v['recording_id'])) {
                    abort_unless($user->settings()['microphone'], 403, 'Enable recording to submit recorded material.');
                }
                if (isset($v['recording_id'])) {
                    abort_unless($parent && $parent->recording_id === $v['recording_id'] && $speech === null, 422, 'Use your device to record a new response.');
                    Recording::available($user->id, $v['recording_id']);
                } else {
                    abort_unless($speech || trim($v['answer'] ?? '') !== '', 422, 'Record or enter a practice transcript.');
                }
            } else {
                abort_if(empty(trim($v['answer'] ?? '')), 422, 'Enter a response.');
            }
            if (isset($item['options'])) {
                abort_unless(in_array($v['answer'], $item['options'], true), 422, 'Choose a listed response.');
            }
            if (isset($v['plan_id'])) {
                $plan = DailyPlan::where('user_id', $user->id)->findOrFail($v['plan_id']);
                abort_unless(in_array($v['task'], $plan->tasks, true), 422, 'Task is outside this plan.');
            }
            $prompt = match ($v['phase']) {
                'transfer' => $parent->feedback['transfer_prompt'],
                'retry' => $parent->prompt ?? $item['prompt'],
                default => Practice::prompt($item, $user->settings()),
            };
            $a = Attempt::create(['learning_provider' => config('learning.provider'), 'prompt' => $prompt, 'bank_version' => Bank::VERSION, 'plan_id' => $v['plan_id'] ?? null, 'user_id' => $user->id, 'request_id' => $v['request_id'], 'task' => $v['task'], 'skill' => $skill, 'phase' => $v['phase'], 'parent_id' => $parent?->id, 'speech' => $speech, 'recording_id' => $v['recording_id'] ?? null, 'response' => $v['answer'] ?? null, 'state' => 'queued', 'runs' => 1]);
            Budget::reserve($a);
            CoachAttempt::dispatch($a->id);

            return self::view($a->refresh());
        });
    }

    public function show(Request $r, string $id)
    {
        return self::view(Attempt::where('user_id', $r->user()->id)->findOrFail($id));
    }

    public function flagTranscript(Request $r, string $id)
    {
        return DB::transaction(function () use ($r, $id) {
            $attempt = Attempt::where('user_id', $r->user()->id)->lockForUpdate()->findOrFail($id);
            $feedback = $attempt->feedback ?? [];
            abort_unless($attempt->skill === 'speaking' && $attempt->state === 'completed' && in_array($feedback['transcript_source'] ?? '', ['synthetic audio fixture', 'on-device recognition'], true), 422, 'Choose a transcribed speaking sample.');
            if (empty($feedback['transcript_flagged_at'])) {
                $feedback['transcript_flagged_at'] = now()->toISOString();
                $attempt->update(['feedback' => $feedback]);
                Review::removeSource($attempt, $feedback['issues']);
            }

            return self::view($attempt);
        });
    }

    public function recover(Request $r, string $id)
    {
        return DB::transaction(function () use ($r, $id) {
            $a = Attempt::where('user_id', $r->user()->id)->lockForUpdate()->findOrFail($id);
            if ($a->state === 'failed') {
                abort_if($a->runs >= 3, 429, 'Recovery limit reached. Start a fresh task.');
                $a->update(['state' => 'queued', 'runs' => $a->runs + 1]);
                Budget::reserve($a);
                CoachAttempt::dispatch($id);
            }

            return self::view($a->refresh());
        });
    }
}
