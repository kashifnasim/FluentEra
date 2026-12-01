<?php

use App\Learning\CoachDecision;
use App\Learning\FixtureCoach;
use App\Learning\GroundedCoach;
use App\Learning\OpenAiProvider;
use App\Learning\RecognitionCoach;
use App\Learning\TeachingLibrary;
use Illuminate\Support\Facades\Artisan;

Artisan::command('learning:grounding {--text= : One synthetic response} {--topic= : Explicitly requested library ID} {--study-request : Learner asked for a lesson on a topic the replayed selector identifies} {--setting=everyday} {--precise} {--disputed} {--proposal= : Replay a synthetic selector JSON object} {--rows : Show both offline responses for editorial review} {--preview : Bound both proposed model arms without sending requests}', function () {
    $text = $this->option('text');
    if ($text !== null) {
        $context = ['study_request' => $this->option('study-request'), 'requested_pattern' => $this->option('topic'), 'precise_message' => $this->option('precise'), 'wording_disputed' => $this->option('disputed'), 'setting' => $this->option('setting')];
        try {
            $proposal = $this->option('proposal');
            if ($proposal !== null) {
                $proposal = json_decode($proposal, true, 16, JSON_THROW_ON_ERROR);
                if (! is_array($proposal)) {
                    throw new InvalidArgumentException('Expected a selector object.');
                }
            }
            $turn = GroundedCoach::turn($text, $context, $proposal);
            $this->line(json_encode($turn, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } catch (JsonException|InvalidArgumentException|UnexpectedValueException|TypeError) {
            $this->error('Supply a synthetic response and a valid selector object.');

            return 2;
        }

        return 0;
    }
    $path = resource_path('evaluation/grounding-1.json');
    $cases = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    $baseline = new OpenAiProvider('coach-4');
    $cost = ['coach4_nusd' => 0, 'grounded_nusd' => 0];
    $totals = [];
    foreach ($cases as $case) {
        $text = $case['text'];
        $context = $case['context'];
        if ($this->option('preview')) {
            $cost['coach4_nusd'] += $baseline->previewCoaching(GroundedCoach::MODEL, $text, $context);
            $cost['grounded_nusd'] += OpenAiProvider::reservation(GroundedCoach::request($text, $context));

            continue;
        }
        $fixture = CoachDecision::protectReading(FixtureCoach::coach($text, 'Explain another event to an acquaintance.'), $text);
        $turn = GroundedCoach::turn($text, $context);
        $question = str_contains($fixture['retry_prompt'], '?');
        $expected = $case['expected'];
        foreach (['fixture_with_coach4_reading_guard' => [$fixture['corrected_text'], $fixture['issues'][0]['category'] ?? null, $question],
            'local_grounded' => [$turn['correction'], $turn['pattern'], $turn['action'] === 'clarify']] as $arm => [$correction, $pattern, $asked]) {
            $totals[$arm] ??= array_fill_keys(['required_repairs', 'reference_repairs', 'in_library_errors', 'identified_errors', 'no_repair_expected', 'false_corrections', 'clarifications_needed', 'clarifications_given_where_needed', 'unnecessary_interruptions'], 0);
            $counts = &$totals[$arm];
            if ($expected['repair'] !== null) {
                $counts['required_repairs']++;
                $counts['reference_repairs'] += (int) ($correction === $expected['repair']);
                if ($expected['pattern'] !== 'outside') {
                    $counts['in_library_errors']++;
                    $counts['identified_errors'] += (int) ($pattern === $expected['pattern']);
                }
            } else {
                $counts['no_repair_expected']++;
                $counts['false_corrections'] += (int) ($correction !== null);
            }
            $needed = $expected['action'] === 'clarify';
            $counts['clarifications_needed'] += (int) $needed;
            $counts['clarifications_given_where_needed'] += (int) ($needed && $asked);
            $counts['unnecessary_interruptions'] += (int) (! $needed && $asked);
            unset($counts);
        }
        if ($this->option('rows')) {
            $this->line(json_encode(['case' => $case['id'], 'response' => $text, 'context' => $context, 'fixture_with_coach4_reading_guard' => $fixture, 'local_grounded' => $turn], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        }
    }
    $manifest = ['cases' => count($cases), 'corpus_sha256' => hash_file('sha256', $path), 'edition' => TeachingLibrary::EDITION, 'model_requests_made' => 0];
    $this->line(json_encode($manifest + ($this->option('preview') ? ['model' => GroundedCoach::MODEL, 'planned_requests' => 2 * count($cases), ...$cost, 'total_nusd' => array_sum($cost)] : ['offline_counts' => $totals]), JSON_THROW_ON_ERROR));

    return 0;
});

Artisan::command('learning:grounding-replay {archive : Archived Phase 4 mini coaching JSONL}', function () {
    $path = resource_path('evaluation/reliability.json');
    $cases = array_column(json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR), null, 'id');
    $seen = $repairs = $accepted = [];
    $archive = $this->argument('archive');
    if (! is_file($archive) || ! is_readable($archive)) {
        $this->error('Supply a readable local Phase 4 mini archive.');

        return 2;
    }
    foreach (file($archive, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $row = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        $id = $row['id'];
        if (! isset($cases[$id]) || isset($seen[$id]) || $row['corpus_sha256'] !== hash_file('sha256', $path) || $row['source'] !== 'provider' || $row['model'] !== GroundedCoach::MODEL || $row['prompt_version'] !== 'coach-4' || ($row['measurement']['state'] ?? null) !== 'completed') {
            throw new UnexpectedValueException('Archive does not match the completed mini study.');
        }
        $seen[$id] = true;
        $feedback = FixtureCoach::validate($row['feedback'], $cases[$id]['text']);
        if ($feedback['issues'] === []) {
            continue; // The projected feedback no longer carries the original non-error decision.
        }
        $issue = $feedback['issues'][0];
        $repairs[] = $id;
        $proposal = ['decision' => 'grammar_error', 'pattern' => isset(TeachingLibrary::cards()[$issue['category']]) ? $issue['category'] : 'none', 'cue' => $issue['excerpt']];
        $turn = GroundedCoach::turn($cases[$id]['text'], [], $proposal);
        if ($turn['correction'] === $cases[$id]['expected_correction'] && $turn['correction'] !== null) {
            $accepted[] = $id;
        }
    }
    if (count($seen) !== count($cases)) {
        throw new UnexpectedValueException('Incomplete archive.');
    }
    $this->line(json_encode(['archive_cases' => count($seen), 'archived_grammar_decisions' => $repairs, 'grounded_reference_repairs' => $accepted, 'model_requests_made' => 0], JSON_THROW_ON_ERROR));
});

Artisan::command('learning:recognition {text : Synthetic research text} {--observation= : Optional offline model JSON} {--setting=everyday} {--precise} {--disputed}', function () {
    try {
        $input = $this->option('observation');
        $signal = $input === null ? null : json_decode($input, true, 16, JSON_THROW_ON_ERROR);
        if ($input !== null && ! is_array($signal)) {
            throw new UnexpectedValueException('Invalid observation.');
        }
        $turn = RecognitionCoach::turn($this->argument('text'), [
            'setting' => $this->option('setting'), 'precise_message' => $this->option('precise'), 'wording_disputed' => $this->option('disputed'),
        ], $signal);
        $this->line(json_encode($turn, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    } catch (JsonException|InvalidArgumentException|UnexpectedValueException $error) {
        $this->error('Supply synthetic text and a valid research observation.');

        return 2;
    }

    return 0;
});
