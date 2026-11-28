<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('learning:prune', function () {
    $count = DB::table('recordings')->whereNotNull('expires_at')->where('expires_at', '<=', now())->delete();
    DB::table('personal_access_tokens')->whereNotNull('expires_at')->where('expires_at', '<=', now())->delete();
    $this->info('Expired recordings removed: '.$count);
});
Schedule::command('learning:prune')->hourly();
Artisan::command('learning:usage', function () {
    $this->line(json_encode(DB::table('provider_usage')->where('created_at', '>=', now()->startOfMonth())->groupBy('state')->selectRaw('state, count(*) as requests, sum(reserved_cents) as reserved_cents, sum(actual_cents) as actual_cents')->get()));
});
