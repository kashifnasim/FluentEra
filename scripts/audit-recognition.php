<?php

/** Offline research. Read frozen case inputs before comparing predictions with judgments. */
declare(strict_types=1);

use App\Learning\GroundedCoach;
use App\Learning\RecognitionCoach;
use Illuminate\Contracts\Console\Kernel;

chdir(__DIR__.'/../apps/api');
require 'vendor/autoload.php';
(require 'bootstrap/app.php')->make(Kernel::class)->bootstrap();

function readCases(string $name): array
{
    return json_decode(file_get_contents(resource_path('evaluation/'.$name.'.json')), true, flags: JSON_THROW_ON_ERROR);
}

function auditRow(string $id, array $old, array $new, string $expected, ?string $topic, array $repairs): void
{
    $result = ['id' => $id, 'expected_action' => $expected, 'topic' => $topic];
    foreach (['frozen' => $old, 'candidate' => $new] as $key => $turn) {
        $result[$key] = ['action' => $turn['action'], 'correction' => $turn['correction'], 'reference_match' => $turn['correction'] !== null && in_array($turn['correction'], $repairs, true),
            'pattern' => $turn['pattern'], 'proof' => $turn['proof'] ?? null, 'question' => $turn['question'], 'transfer' => $turn['lesson']['transfer'] ?? null];
    }
    echo json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE).PHP_EOL;
}

$source = $argv[1] ?? 'holdout';
if ($source === 'holdout') {
    $corpus = readCases('independent-6');
    foreach ($corpus['cases'] as $case) {
        $context = $case['context'];
        $context['wording_disputed'] = $context['recognition'] === 'disputed';
        $old = GroundedCoach::turn($case['text'], $context);
        $new = RecognitionCoach::turn($case['text'], $context);
        auditRow($case['id'], $old, $new, $case['expected_action'], $case['topic'], $case['accepted_repairs']);
    }
} elseif ($source === 'paired' && is_dir($argv[2] ?? '')) {
    $records = glob($argv[2].'/result-*.json');
    $cases = array_column(readCases('grounding-1'), null, 'id');
    $seen = [];
    foreach ($records as $file) {
        $row = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        if ($row['arm'] !== 'selector') {
            continue;
        }
        $id = $row['id'];
        if (isset($seen[$id]) || ! isset($cases[$id]) || $row['measurement']['state'] !== 'completed') {
            throw new UnexpectedValueException('Unexpected study record.');
        }
        $seen[$id] = true;
        $c = $cases[$id];
        $old = GroundedCoach::turn($c['text'], $c['context'], $row['decoded']);
        if ($row['shown'] !== $old) {
            throw new UnexpectedValueException('Frozen projection differs from the dispatch record.');
        }
        $new = RecognitionCoach::turn($c['text'], $c['context'], $row['decoded']);
        auditRow($id, $old, $new, $c['expected']['action'], $c['expected']['pattern'], [$c['expected']['repair']]);
    }
    if (count($seen) !== count($cases)) {
        throw new UnexpectedValueException('Missing paired selector records.');
    }
} elseif ($source === 'archive' && is_file($argv[2] ?? '')) {
    $cases = array_column(readCases('reliability'), null, 'id');
    foreach (file($argv[2], FILE_SKIP_EMPTY_LINES) as $line) {
        $r = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        if ($r['model'] !== GroundedCoach::MODEL || $r['prompt_version'] !== 'coach-4' || $r['corpus_sha256'] !== hash_file('sha256', resource_path('evaluation/reliability.json'))) {
            throw new UnexpectedValueException('Wrong archive.');
        }
        if (! ($issue = $r['feedback']['issues'][0] ?? null)) {
            continue;
        }
        $c = $cases[$r['id']];
        $signal = ['decision' => 'grammar_error', 'pattern' => $issue['category'], 'cue' => $issue['excerpt']];
        $old = GroundedCoach::turn($c['text'], [], $signal);
        $new = RecognitionCoach::turn($c['text'], [], $signal + ['correction' => $r['feedback']['corrected_text']]);
        auditRow($r['id'], $old, $new, 'repair', null, [$c['expected_correction']]);
    }
} else {
    fwrite(STDERR, "Use holdout, paired PRIVATE_STUDY_DIRECTORY, or archive PHASE4_MINI_JSONL.\n");
    exit(2);
}
