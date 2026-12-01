<?php

/** Synthetic, offline-only Phase 7 comparison. No provider transport or personal data input. */
declare(strict_types=1);

use App\Learning\AiContract;
use App\Learning\GroundedCoach;
use App\Learning\HybridCoach;
use App\Learning\OpenAiProvider;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Process\Process;

chdir(__DIR__.'/../apps/api');
require 'vendor/autoload.php';
(require 'bootstrap/app.php')->make(Kernel::class)->bootstrap();

function readJson(string $path): array
{
    return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

function runChecker(array $texts, string $lib): array
{
    if (! is_file($lib.'/languagetool.jar')) {
        throw new RuntimeException('Supply the extracted local LanguageTool 6.8 libexec directory.');
    }
    $inputs = [];
    $lines = [];
    foreach ($texts as $text) {
        foreach (HybridCoach::VARIETIES as $locale) {
            $id = hash('sha256', $locale."\n".$text);
            $inputs[$id] = [$text, $locale];
            $lines[$id] = json_encode(['id' => $id, 'text' => $text, 'variety' => $locale], JSON_THROW_ON_ERROR);
        }
    }
    if (! $lines) {
        return [];
    }
    $process = new Process(['/usr/bin/sandbox-exec', '-p', '(version 1) (allow default) (deny network*)', 'java', '-Xmx1800m', '-Djava.awt.headless=true', '-cp', $lib.'/*:'.$lib.'/libs/*', __DIR__.'/IndependentForms.java']);
    $process->setTimeout(240);
    $process->setInput(implode("\n", $lines)."\n");
    $process->mustRun();
    $checks = [];
    foreach (explode("\n", trim($process->getOutput())) as $line) {
        $row = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        if (! isset($inputs[$row['id']]) || ! is_array($row['matches'])) {
            throw new UnexpectedValueException('Unexpected or duplicate local result.');
        }
        [$text,$locale] = $inputs[$row['id']];
        unset($inputs[$row['id']]);
        $checks[$text][$locale] = $row['matches'];
    }
    if ($inputs) {
        throw new UnexpectedValueException('Incomplete local results.');
    }

    return $checks;
}

$mode = $argv[1] ?? 'preview';
if (! in_array($mode, ['preview', 'local', 'replay', 'archive'], true)) {
    throw new InvalidArgumentException('Use preview, local LIBEXEC, replay LIBEXEC RECORDS.json or archive LIBEXEC PHASE6_DIRECTORY.');
}
$archive = $mode === 'archive';
$corpus = resource_path('evaluation/'.($archive ? 'grounding-1' : 'personal-beta-7').'.json');
$digest = hash_file('sha256', $corpus);
if (! $archive && $digest !== '0bbaa53d94bb72a5c4be15fa991b5e172be8dd21f58452dda56fa572aeed6668') {
    throw new UnexpectedValueException('Sealed cohort changed.');
}
$data = readJson($corpus);
$cases = $archive ? $data : $data['cases'];
$provider = new OpenAiProvider('coach-4');
$requests = [];
$texts = [];
foreach ($cases as $case) {
    $id = $case['id'];
    if (array_key_exists($id, $requests)) {
        throw new UnexpectedValueException('Duplicate case.');
    }
    $requests[$id] = null;
    if (HybridCoach::disputed($case['context'])) {
        continue;
    }
    $texts[] = $case['text'];
    $body = $provider->coachingBody(GroundedCoach::MODEL, $case['text'], $case['context']);
    $requests[$id] = ['sha256' => hash('sha256', json_encode($body, JSON_THROW_ON_ERROR)), 'reserve_nusd' => OpenAiProvider::reservation($body)];
}
$manifest = ['model' => GroundedCoach::MODEL, 'corpus_sha256' => $digest, 'requests' => $requests, 'calls' => count(array_filter($requests)), 'reserve_nusd' => array_sum(array_column(array_filter($requests), 'reserve_nusd'))];
if ($mode === 'preview') {
    echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
    exit;
}

$records = [];
if ($archive) {
    foreach (glob(($argv[3] ?? '').'/result-*.json') as $file) {
        $row = readJson($file);
        if ($row['arm'] !== 'coach4') {
            continue;
        }
        if (isset($records[$row['id']]) || ! array_key_exists($row['id'], $requests) || (json_decode($row['raw'], true, flags: JSON_THROW_ON_ERROR)['model'] ?? '') !== GroundedCoach::MODEL) {
            throw new UnexpectedValueException('Unexpected historical response.');
        }
        $records[$row['id']] = $row;
    }
    if (count($records) !== count($cases)) {
        throw new UnexpectedValueException('Incomplete history.');
    }
} elseif ($mode === 'replay') {
    $bundle = readJson($argv[3]);
    if ($bundle['manifest'] !== $manifest) {
        throw new UnexpectedValueException('Wrong frozen study manifest.');
    }
    foreach ($bundle['records'] as $row) {
        $id = $row['id'];
        if (! isset($requests[$id]) || isset($records[$id]) || $requests[$id]['sha256'] !== $row['request_sha256'] || $row['model'] !== GroundedCoach::MODEL) {
            throw new UnexpectedValueException('Wrong model, request or case.');
        }
        $records[$id] = $row;
    }
    if (count($records) !== $manifest['calls']) {
        throw new UnexpectedValueException('Incomplete replay. Retain uncertain attempts for reconciliation.');
    }
}
$feedback = [];
foreach ($cases as $case) {
    $id = $case['id'];
    if (! isset($requests[$id],$records[$id]) || $records[$id]['measurement']['state'] !== 'completed') {
        continue;
    }
    $decoded = $records[$id]['decoded'];
    try {
        AiContract::check($decoded, AiContract::schema('coach', 'coach-4'));
        $feedback[$id] = AiContract::feedback($decoded, $case['text'], GroundedCoach::MODEL, 'coach-4');
    } catch (UnexpectedValueException $error) {
        continue;
    }
    foreach ($feedback[$id]['issues'] as $issue) {
        $texts[] = str_replace($issue['excerpt'], $issue['correction'], $case['text']);
    }
}
$start = hrtime(true);
$checks = runChecker(array_unique($texts), $argv[2] ?? '');
$extra = [];
foreach ($cases as $case) {
    $source = $case['text'];
    foreach ($checks[$source][$case['context']['variety'] ?? 'en-US'] ?? [] as $match) {
        foreach ($match['suggestions'] as $candidate) {
            if (HybridCoach::articleOnly($source, $candidate) && ! isset($checks[$candidate])) {
                $extra[] = $candidate;
            }
        }
    }
}
$checks += runChecker(array_unique($extra), $argv[2] ?? '');
$rows = [];
foreach ($cases as $case) {
    $id = $case['id'];
    $source = $case['text'];
    $ctx = $case['context'];
    $disputed = HybridCoach::disputed($ctx);
    $pending = ['action' => isset($records[$id]) ? 'unusable_response' : 'awaiting_inference'];
    $mini = $feedback[$id] ?? $pending;
    $local = $checks[$source][$ctx['variety'] ?? 'en-US'] ?? [];
    if ($disputed) {
        $mini = $local = ['action' => 'clarify', 'question' => 'Which words did you intend to say?'];
    }
    $hybrid = $disputed || isset($feedback[$id]) ? HybridCoach::decide($source, $ctx, $records[$id]['decoded']['decision'] ?? '', $mini, $checks) : $pending;
    $rows[$id] = ['mini' => $mini, 'local' => $local, 'hybrid' => $hybrid, 'grounded' => HybridCoach::teach($hybrid, $ctx['setting'] ?? 'everyday')];
}
echo json_encode(['manifest' => $manifest, 'mode' => $mode, 'local_wall_ms' => round((hrtime(true) - $start) / 1e6), 'rows' => $rows], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE).PHP_EOL;
