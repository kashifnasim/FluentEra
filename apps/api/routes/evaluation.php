<?php

use App\Learning\FixtureCoach;
use App\Learning\LearningProvider;
use App\Learning\TeachingEvaluation;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('learning:evaluate {--live} {--limit=48} {--cases= : Comma-separated synthetic case IDs} {--run-id=} {--responses=} {--record= : New private JSONL file for offline review and replay}', function () {
    $cases = json_decode(file_get_contents(resource_path('evaluation/teaching.json')), true, flags: JSON_THROW_ON_ERROR);
    $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => count($cases)]]);
    if ($limit === false || ($this->option('responses') && $this->option('live'))) {
        $this->error('Choose one source and a valid case limit.');

        return 1;
    }
    if ($selection = $this->option('cases')) {
        $ids = array_map('trim', explode(',', $selection));
        if (array_diff($ids, array_column($cases, 'id')) || count(array_unique($ids)) !== count($ids) || count($ids) > $limit) {
            $this->error('Select unique known case IDs within the limit.');

            return 1;
        }
        $cases = array_values(array_filter($cases, fn ($case) => in_array($case['id'], $ids, true)));
    } else {
        $cases = array_slice($cases, 0, $limit);
    }
    $answers = [];
    $source = 'deterministic fixture baseline';
    if ($file = $this->option('responses')) {
        $source = 'supplied responses';
        if (str_contains($file, '://') || ! is_file($file) || ! is_readable($file) || filesize($file) > 8388608) {
            $this->error('Supply a readable local synthetic response file of up to 8 MiB.');

            return 1;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $row = json_decode($line, true, 32);
            if (! is_string($row['id'] ?? null) || ! is_array($row['feedback'] ?? null) || isset($answers[$row['id']])) {
                $this->error('Each row requires a unique case ID and a feedback object.');

                return 1;
            }
            $answers[$row['id']] = $row['feedback'];
        }
        if (count($answers) !== count($cases) || array_diff(array_column($cases, 'id'), array_keys($answers))) {
            $this->error('Supply one response per selected case.');

            return 1;
        }
    }
    if ($this->option('live')) {
        if (config('learning.provider') !== 'openai' || ! preg_match('/^[A-Za-z0-9_-]{1,50}$/D', (string) $this->option('run-id'))) {
            $this->error('Select the approved OpenAI provider and a unique run ID.');

            return 1;
        }
        $user = User::findOrFail(config('learning.owner_id'));
        $source = config('learning.ai.model');
    }
    $record = null;
    if ($path = $this->option('record')) {
        $mask = umask(0077);
        try {
            $record = str_contains($path, '://') ? false : @fopen($path, 'xb');
        } finally {
            umask($mask);
        }
        if (! $record) {
            $this->error('Choose an unused local path in a writable private directory.');

            return 1;
        }
    }
    $failed = [];
    try {
        foreach ($cases as $case) {
            $context = ['task' => $case['prompt'], 'skill' => $case['skill'], 'practice_level' => $case['level'], 'transfer' => 'Apply the same pattern in a different setting.'];
            if ($this->option('live')) {
                $key = 'evaluation/'.$this->option('run-id').'/'.$case['id'];
                $feedback = json_decode(app(LearningProvider::class)->coach($user, $key, $case['text'], $context), true, flags: JSON_THROW_ON_ERROR);
            } else {
                $feedback = $answers[$case['id']] ?? FixtureCoach::coach($case['text'], $context['transfer']);
            }
            if ($record) {
                $line = json_encode(['id' => $case['id'], 'feedback' => $feedback], JSON_THROW_ON_ERROR).PHP_EOL;
                if (fwrite($record, $line) !== strlen($line) || ! fflush($record)) {
                    throw new RuntimeException('Could not save the evaluation record.');
                }
            }
            $findings = TeachingEvaluation::findings($case, $feedback);
            if ($findings) {
                $failed[$case['id']] = $findings;
            }
        }
    } finally {
        if ($record) {
            fclose($record);
        }
    }
    $this->line(json_encode(['source' => $source, 'cases' => count($cases), 'passed' => count($cases) - count($failed), 'findings' => $failed], JSON_THROW_ON_ERROR));

    return $failed ? 1 : 0;
});
