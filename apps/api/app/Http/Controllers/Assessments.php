<?php

namespace App\Http\Controllers;

use App\Learning\Bank;
use App\Learning\DeviceSpeech;
use App\Learning\Diagnostic;
use App\Learning\LearningProvider;
use App\Models\AssessmentRun;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Assessments
{
    private function owned(Request $r, string $id)
    {
        return AssessmentRun::where('user_id', $r->user()->id)->whereKey($id);
    }

    private function view(AssessmentRun $run): array
    {
        $next = [];
        foreach (Bank::SKILLS as $skill) {
            $item = Diagnostic::next($run, $skill);
            $next[$skill] = $item ? Bank::present($item) : null;
        }

        return ['id' => $run->id, 'learning_provider' => $run->learning_provider, 'bank_edition' => $run->bank_edition, 'pool' => $run->pool, 'finished_at' => $run->finished_at, 'next' => $next, 'results' => $run->results];
    }

    public function start(Request $r)
    {
        $r->validate(['followup' => 'sometimes|boolean', 'after' => 'nullable|uuid']);
        abort_unless($r->user()->settings()['adult'], 403, 'Complete your learning preferences.');

        return DB::transaction(function () use ($r) {
            User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $edition = ['learning_provider' => config('learning.provider'), 'bank_edition' => Bank::assessmentEdition()];
            $pool = $r->boolean('followup') ? 'followup' : 'diagnostic';
            if ($pool === 'followup') {
                abort_unless(AssessmentRun::where('user_id', $r->user()->id)->where('pool', 'diagnostic')->where($edition)->whereNotNull('finished_at')->exists(), 409, 'Finish the initial diagnostic first.');
            }
            if ($r->filled('after')) {
                $previous = $this->owned($r, $r->input('after'))->whereNotNull('finished_at')->firstOrFail();
                abort_unless($previous->learning_provider === $edition['learning_provider'] && $previous->bank_edition === $edition['bank_edition'], 409, 'Start the diagnostic for the current assessment provider.');
                $pool = match ($previous->pool) {
                    'diagnostic' => 'followup','followup' => 'checkpoint',default => null
                };
                abort_unless($pool, 409, 'You have completed this edition of the held-out item bank.');
            }
            $run = AssessmentRun::firstOrCreate(['user_id' => $r->user()->id, 'pool' => $pool] + $edition, ['evidence' => []]);

            return $this->view($run);
        });
    }

    public function show(Request $r, string $id)
    {
        return $this->view($this->owned($r, $id)->firstOrFail());
    }

    public function attempt(Request $r, string $id)
    {
        $v = $r->validate(['skill' => 'required|in:speaking,writing,listening,reading', 'item' => 'required|string|max:120', 'answer' => 'nullable|string|max:3000', 'skip' => 'sometimes|boolean', 'recording_id' => 'nullable|uuid']);

        return DB::transaction(function () use ($r, $id, $v) {
            $run = $this->owned($r, $id)->lockForUpdate()->firstOrFail();
            $skill = $v['skill'];
            $e = $run->evidence;
            abort_if($r->has('audio') || $r->hasFile('audio') || ($skill !== 'speaking' && $r->filled('speech')), 422);
            $skipped = $r->boolean('skip');
            $text = $v['answer'] ?? '';
            $speech = ! $skipped && $skill === 'speaking' ? DeviceSpeech::read($r->input('speech')) : null;
            $index = array_search($v['item'], array_column($e[$skill] ?? [], 'item'), true);
            if ($index !== false) {
                $saved = $e[$skill][$index];
                $matches = $saved['skipped'] === $skipped;
                if ($matches && ! $skipped) {
                    $matches = $skill === 'speaking'
                        ? $text === '' && ($saved['recording_id'] ?? null) === ($v['recording_id'] ?? null) && DeviceSpeech::same($saved['speech'] ?? null, $speech)
                        : $saved['response'] === $text;
                }
                abort_unless($matches, 409, 'A different response is already saved. Resume the assessment.');

                return $this->view($run);
            }
            $item = Diagnostic::next($run, $skill);
            abort_unless($item && $item['id'] === $v['item'], 409, 'This task has changed. Resume the assessment.');
            if (! $skipped && in_array($skill, ['writing', 'speaking'], true)) {
                abort_unless($r->user()->settings()['ai'], 403, 'Enable response processing or skip this task.');
            }
            if (! $skipped && $skill === 'speaking') {
                abort_unless($r->user()->settings()['microphone'] && ! isset($v['recording_id']) && $text === '', 422, 'Use an independent device transcript or skip.');
                abort_unless($speech, 422, 'Record a response or skip.');
                $text = $speech['transcript'];
            }
            abort_if(! $skipped && $skill !== 'speaking' && $text === '', 422, 'Enter a response or skip.');
            $excerpt = $skipped ? '' : mb_substr($text, 0, 240);
            $provider = 'keyed-1';
            if ($skipped) {
                $met = null;
                $observation = 'Task skipped.';
                $provider = 'none';
            } elseif (isset($item['options'])) {
                $met = Bank::evaluate($item, $text);
                $observation = $met ? 'Selected the source-supported answer.' : 'The source does not support the selected answer.';
            } else {
                abort_unless($run->learning_provider === config('learning.provider'), 409, 'Resume with the original provider or finish and start a fresh assessment.');
                try {
                    $finding = app(LearningProvider::class)->assess($r->user(), "$run->id/$item[id]", $item, $text);
                } catch (\UnexpectedValueException) {
                    abort(503, 'Assessment processing is unavailable. Retry this item or skip the skill.');
                }
                ['met' => $met, 'observation' => $observation, 'excerpt' => $excerpt, 'provider' => $provider] = $finding;
            }
            $e[$skill][] = ['item' => $item['id'], 'level' => $item['level'], 'met' => $met, 'skipped' => $skipped, 'response' => $skipped ? null : $text, 'speech' => $speech, 'recording_id' => null, 'descriptor_id' => $skill.'.'.$item['level'], 'excerpt' => $excerpt, 'provider' => $provider, 'observation' => $observation, 'at' => now()->toISOString()];
            $run->evidence = $e;
            $run->save();

            return $this->view($run);
        });
    }

    public function finish(Request $r, string $id)
    {
        return DB::transaction(function () use ($r, $id) {
            $run = $this->owned($r, $id)->lockForUpdate()->firstOrFail();
            if (! $run->finished_at) {
                $run->forceFill(['results' => Diagnostic::results($run->evidence), 'finished_at' => now()])->save();
            }

            return $this->view($run);
        });
    }
}
