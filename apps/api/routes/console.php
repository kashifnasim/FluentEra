<?php

use App\Models\Attempt;
use App\Operations\AiMeter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('learning:prune', function () {
    $count = DB::table('recordings')->whereNotNull('expires_at')->where('expires_at', '<=', now())->delete();
    DB::table('personal_access_tokens')->whereNotNull('expires_at')->where('expires_at', '<=', now())->delete();
    $this->info('Expired recordings removed: '.$count);
});
Schedule::command('learning:prune')->hourly();
Artisan::command('learning:usage {--operations} {--calls : Most recent 100 calls this month for invoice reconciliation} {--evaluation= : Return calls for one synthetic evaluation run across all dates}', function () {
    $start = now()->utc()->startOfMonth();
    if ($this->option('calls')) {
        if (($run = $this->option('evaluation')) !== null) {
            if (! preg_match('/^[A-Za-z0-9_-]{1,50}$/D', $run) || ! config('learning.owner_id')) {
                $this->error('Supply the evaluation run ID and configure its beta owner.');

                return 2;
            }
            $owner = AiMeter::tag(config('learning.owner_id'));
            $cases = json_decode(file_get_contents(resource_path('evaluation/teaching.json')), true, flags: JSON_THROW_ON_ERROR);
            $reliability = json_decode(file_get_contents(resource_path('evaluation/reliability.json')), true, flags: JSON_THROW_ON_ERROR);
            $operations = array_map(fn ($id) => AiMeter::tag("$owner/coach/evaluation/$run/$id"), array_column([...$cases, ...$reliability], 'id'));
            $calls = AiMeter::connection()->table('ai_calls')->whereIn('operation', $operations);
        } else {
            $calls = DB::table('ai_calls')->where('created_at', '>=', $start);
        }
        $this->line($calls->latest('id')->limit(100)->get(['id', 'created_at', 'provider_response_id', 'purpose', 'model', 'state', 'input_tokens', 'cached_tokens', 'output_tokens', 'estimate_nusd', 'usage_nusd', 'invoice_nusd', 'latency_ms'])->toJson());

        return;
    }
    $usage = DB::table('provider_usage')->where('created_at', '>=', $start)->groupBy('state')->selectRaw('state, count(*) as requests, sum(reserved_cents) as reserved_cents, sum(actual_cents) as actual_cents')->get();
    if (! $this->option('operations')) {
        $this->line($usage->toJson());

        return;
    }
    $waiting = DB::table('attempts')->where('state', 'queued');
    $oldest = $waiting->min('updated_at');
    $elapsed = Attempt::where('state', 'completed')->where('updated_at', '>=', $start)->latest('updated_at')->limit(100)->get(['created_at', 'updated_at'])->map(fn ($a) => $a->created_at->diffInSeconds($a->updated_at));
    $summary = [
        'ai_by_model' => DB::table('ai_calls')->where('created_at', '>=', $start)->groupBy('model', 'purpose', 'state')
            ->selectRaw('model, purpose, state, count(*) as requests, sum(input_tokens) as input_tokens, sum(output_tokens) as output_tokens, sum(cached_tokens) as cached_tokens, avg(latency_ms) as mean_latency_ms, sum(estimate_nusd) as estimated_max_nusd, sum(usage_nusd) as metered_nusd, sum(invoice_nusd) as invoiced_nusd, count(invoice_nusd) as reconciled_requests')->get(),
        'period_start' => $start->toISOString(),
        'usage' => $usage,
        'queued' => $waiting->count(),
        'oldest_queued_seconds' => $oldest ? (int) CarbonImmutable::parse($oldest)->diffInSeconds(now()) : null,
        'failed_attempts' => DB::table('attempts')->where('state', 'failed')->where('updated_at', '>=', $start)->count(),
        'completed_latency_sample_size' => $elapsed->count(),
        'median_seconds_from_submission_to_completion' => $elapsed->median(),
        'accepted_sandbox_events' => DB::table('billing_events')->where('created_at', '>=', $start)->where('id', 'like', 'sandbox.%')->count(),
    ];
    $this->line(json_encode($summary, JSON_THROW_ON_ERROR));
});

Artisan::command('learning:reconcile {call : Local AI call ID} {nanodollars : Confirmed attributable invoice amount in billionths of USD}', function () {
    $amount = (string) $this->argument('nanodollars');
    if (! ctype_digit($amount) || strlen($amount) > 12 || ! ctype_digit((string) $this->argument('call'))) {
        $this->error('Supply a numeric call ID and a nonnegative integer amount.');

        return 1;
    }
    $count = DB::table('ai_calls')->where('id', $this->argument('call'))->whereNull('invoice_nusd')->update(['invoice_nusd' => (int) $amount]);
    $this->line($count ? 'Invoice amount recorded.' : 'No unreconciled call matched.');

    return $count ? 0 : 1;
});

require __DIR__.'/evaluation.php';
require __DIR__.'/grounding.php';
