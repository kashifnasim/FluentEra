<?php

use App\Learning\FixtureCoach;
use App\Learning\OpenAiProvider;
use App\Learning\TeachingEvaluation;
use App\Models\User;
use App\Operations\AiMeter;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

Artisan::command('learning:evaluate {--suite=teaching} {--live} {--preview : Calculate the reservation without sending requests} {--model=} {--max-cents=} {--prompt-version=} {--limit=} {--cases= : Comma-separated synthetic case IDs} {--run-id=} {--responses=} {--record= : New private JSONL file for offline review and replay}', function () {
    $suite = $this->option('suite');
    if (! in_array($suite, ['teaching', 'reliability'], true)) {
        $this->error('Unknown synthetic suite.');

        return 2;
    }
    $corpus = file_get_contents(resource_path('evaluation/'.$suite.'.json'));
    $cases = json_decode($corpus, true, flags: JSON_THROW_ON_ERROR);
    $live = $this->option('live');
    $preview = $this->option('preview');
    $model = $this->option('model');
    $version = $this->option('prompt-version') ?? OpenAiProvider::COACH_VERSION;
    if (($live || $preview) && (! isset(AiMeter::RATES[$model]) || ! in_array($version, OpenAiProvider::COACH_VERSIONS, true))) {
        $this->error('Choose a supported model snapshot and coaching prompt.');

        return 2;
    }
    if (($preview && ($live || $this->option('record'))) || ($this->option('responses') !== null && ($preview || $live))) {
        $this->error('Select a single evaluation source.');

        return 2;
    }
    $limit = filter_var($this->option('limit') ?? count($cases), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => count($cases)]]);
    if ($limit === false) {
        $this->error('Choose one source and a valid case limit.');

        return 1;
    }
    if (($selection = $this->option('cases')) !== null) {
        $ids = array_map('trim', explode(',', $selection));
        if (array_diff($ids, array_column($cases, 'id')) || count(array_unique($ids)) !== count($ids) || count($ids) > $limit) {
            $this->error('Select unique known case IDs within the limit.');

            return 1;
        }
        $cases = array_values(array_filter($cases, fn ($case) => in_array($case['id'], $ids, true)));
    } else {
        $cases = array_slice($cases, 0, $limit);
    }
    $contextFor = fn ($case) => ['task' => $case['prompt'], 'skill' => $case['skill'], 'practice_level' => $case['level'], 'transfer' => 'Apply the same pattern in a different setting.'];
    $manifest = ['corpus_sha256' => hash('sha256', $corpus), 'selected' => array_column($cases, 'id'), 'checks' => TeachingEvaluation::VERSION];
    if ($live || $preview) {
        $provider = new OpenAiProvider($version);
        $bound = array_sum(array_map(fn ($case) => $provider->previewCoaching($model, $case['text'], $contextFor($case)), $cases));
        $cents = (int) ceil($bound / 10000000);
        if ($preview) {
            $this->line(json_encode($manifest + ['model' => $model, 'prompt_version' => $version, 'calls' => count($cases), 'reservation_nusd' => $bound, 'max_cents' => $cents], JSON_THROW_ON_ERROR));

            return 0;
        }
        $cap = filter_var($this->option('max-cents'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($model !== config('learning.ai.model') || ! $this->option('record') || (! $this->option('limit') && ! $this->option('cases')) || $cap === false || $cap < $cents) {
            $this->error('Live evaluation needs the configured snapshot, explicit cases or limit, a new record path and a sufficient explicit cap in US cents.');

            return 2;
        }
    }
    $answers = [];
    $source = 'deterministic fixture baseline';
    if (($file = $this->option('responses')) !== null) {
        $source = 'supplied responses';
        if (str_contains($file, '://') || ! is_file($file) || ! is_readable($file) || filesize($file) > 8388608) {
            $this->error('Supply a readable local synthetic response file of up to 8 MiB.');

            return 1;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $row = json_decode($line, true, 32);
            if ((isset($row['corpus_sha256']) && $row['corpus_sha256'] !== $manifest['corpus_sha256']) || ! is_string($row['id'] ?? null) || ! is_array($row['feedback'] ?? null) || isset($answers[$row['id']])) {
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
    if (($path = $this->option('record')) !== null) {
        $mask = umask(0077);
        try {
            $record = $path === '' || str_contains($path, '://') ? false : @fopen($path, 'xb');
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
            $context = $contextFor($case);
            $measurement = null;
            $interrupted = false;
            if ($live) {
                $key = 'evaluation/'.$this->option('run-id').'/'.$case['id'];
                try {
                    $feedback = json_decode($provider->coach($user, $key, $case['text'], $context), true, flags: JSON_THROW_ON_ERROR);
                } catch (UnexpectedValueException|HttpExceptionInterface) {
                    $feedback = null;
                    $interrupted = true;
                }
                $measurement = $provider->measurement();
            } else {
                $feedback = $answers[$case['id']] ?? FixtureCoach::coach($case['text'], $context['transfer']);
            }
            $findings = $interrupted ? ['incomplete_call'] : TeachingEvaluation::findings($case, $feedback);
            if ($record) {
                $line = json_encode($manifest + ['id' => $case['id'], 'source' => $live ? 'provider' : ($answers ? 'replay' : 'fixture'),
                    'run_id' => $this->option('run-id'), 'model' => $live ? $model : ($feedback['provider'] ?? 'unknown'),
                    'prompt_version' => $live ? $version : ($feedback['rubric'] ?? 'unknown'), 'measurement' => $measurement,
                    'feedback' => $feedback, 'findings' => $findings], JSON_THROW_ON_ERROR).PHP_EOL;
                if (fwrite($record, $line) !== strlen($line) || ! fflush($record)) {
                    throw new RuntimeException('Could not save the evaluation record.');
                }
            }
            if ($interrupted) {
                $this->error('Evaluation stopped on the first unsuccessful call. Inspect the saved record and ledger before authorizing more calls.');

                return 2;
            }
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

Artisan::command('learning:compare-reliability {directory : Existing private results directory} {--preview} {--max-cents= : Total authorized US cents across both models}', function () {
    $models = ['mini' => 'gpt-5.4-mini-2026-03-17', 'full' => 'gpt-5.4-2026-03-05'];
    $directory = realpath($this->argument('directory'));
    $cap = filter_var($this->option('max-cents'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);
    if ($cap === false || ! $directory || ! is_dir($directory) || (fileperms($directory) & 0077) !== 0) {
        $this->error('Choose a private directory and an aggregate ceiling of 1–200 US cents.');

        return 2;
    }
    $options = ['--suite' => 'reliability', '--prompt-version' => 'coach-4', '--limit' => 16];
    $bound = 0;
    $previews = [];
    foreach ($models as $name => $model) {
        $buffer = new BufferedOutput;
        if ($this->runCommand('learning:evaluate', $options + ['--preview' => true, '--model' => $model], $buffer) !== 0) {
            return 2;
        }
        $previews[$name] = json_decode($buffer->fetch(), true, flags: JSON_THROW_ON_ERROR);
        $bound += $previews[$name]['reservation_nusd'];
    }
    $this->line(json_encode(['previews' => $previews, 'total_max_nusd' => $bound, 'cap_cents' => $cap], JSON_THROW_ON_ERROR));
    if ($bound > $cap * 10000000 || $previews['mini']['calls'] !== 16 || $previews['mini']['selected'] !== $previews['full']['selected']) {
        $this->error('The complete matched study cannot proceed within this plan.');

        return 2;
    }
    if ($this->option('preview')) {
        return 0;
    }
    if (config('learning.provider') !== 'openai' || ! config('learning.ai.approved') || config('learning.ai.total_cents') > $cap) {
        $this->error('Use a study-only process with the aggregate ledger ceiling enabled.');

        return 2;
    }
    // Exclusive journal plus unique case reservations prevent replay even after a process crash.
    $journal = @fopen($directory.'/study.json', 'xb');
    if (! $journal) {
        $this->error('This study directory already has a run.');

        return 2;
    }
    try {
        $record = json_encode(['previews' => $previews, 'total_max_nusd' => $bound, 'cap_cents' => $cap], JSON_THROW_ON_ERROR);
        if (fwrite($journal, $record) !== strlen($record) || ! fflush($journal)) {
            throw new RuntimeException('Could not persist study preflight.');
        }
    } finally {
        fclose($journal);
    }
    $originalModel = config('learning.ai.model');
    try {
        foreach (['fixture' => null] + $models as $name => $model) {
            $arm = $options + ['--record' => "$directory/$name.jsonl"];
            if ($model !== null) {
                config(['learning.ai.model' => $model]);
                $arm += ['--live' => true, '--model' => $model, '--max-cents' => $cap, '--run-id' => 'reliability-v1-'.$name];
            }
            $buffer = new BufferedOutput;
            $status = $this->runCommand('learning:evaluate', $arm, $buffer);
            $output = $buffer->fetch();
            $summary = json_decode(trim($output), true);
            // Exit 1 also represents a complete study with teaching findings.
            if ($status > 1 || ($summary['cases'] ?? 0) !== count($previews['mini']['selected'])) {
                $this->error("Stopped at $name. Preserve partial records and inspect the ledger.");

                return 2;
            }
        }
    } finally {
        config(['learning.ai.model' => $originalModel]);
    }
    $this->info('Three synthetic arms completed.');

    return 0;
});
