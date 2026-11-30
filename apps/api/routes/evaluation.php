<?php

use App\Learning\FixtureCoach;
use App\Learning\OpenAiProvider;
use App\Learning\TeachingEvaluation;
use App\Models\User;
use App\Operations\AiMeter;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

Artisan::command('learning:evaluate {--live} {--preview : Calculate the reservation without sending requests} {--model=} {--max-cents=} {--prompt-version=} {--limit=} {--cases= : Comma-separated synthetic case IDs} {--run-id=} {--responses=} {--record= : New private JSONL file for offline review and replay}', function () {
    $corpus = file_get_contents(resource_path('evaluation/teaching.json'));
    $cases = json_decode($corpus, true, flags: JSON_THROW_ON_ERROR);
    $live = $this->option('live');
    $preview = $this->option('preview');
    $model = $this->option('model');
    $version = $this->option('prompt-version') ?? OpenAiProvider::COACH_VERSION;
    if (($live || $preview) && (! isset(AiMeter::RATES[$model]) || ! in_array($version, ['coach-2', OpenAiProvider::COACH_VERSION], true))) {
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
