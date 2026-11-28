<?php

use App\Models\Attempt;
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
Artisan::command('learning:usage {--operations}', function () {
    $start = now()->utc()->startOfMonth();
    $usage = DB::table('provider_usage')->where('created_at', '>=', $start)->groupBy('state')->selectRaw('state, count(*) as requests, sum(reserved_cents) as reserved_cents, sum(actual_cents) as actual_cents')->get();
    if (! $this->option('operations')) {
        $this->line($usage->toJson());

        return;
    }
    $waiting = DB::table('attempts')->where('state', 'queued');
    $oldest = $waiting->min('updated_at');
    $elapsed = Attempt::where('state', 'completed')->where('updated_at', '>=', $start)->latest('updated_at')->limit(100)->get(['created_at', 'updated_at'])->map(fn ($a) => $a->created_at->diffInSeconds($a->updated_at));
    $summary = [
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
