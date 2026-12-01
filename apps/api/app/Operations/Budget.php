<?php

namespace App\Operations;

use App\Models\Attempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class Budget
{
    // Called inside the same transaction as the attempt and its queued job.
    public static function reserve(Attempt $a): void
    {
        $cfg = config('learning.budget');
        abort_unless($cfg['enabled'], 503, 'Coaching is temporarily paused.');
        DB::table('budget_locks')->where('id', 1)->lockForUpdate()->first();
        $ent = Subscription::state(User::findOrFail($a->user_id));
        $cost = $cfg['per_request_cents'];
        foreach (['day' => now()->startOfDay(), 'month' => now()->startOfMonth()] as $period => $start) {
            $rows = DB::table('provider_usage')->where('created_at', '>=', $start)->where('state', '!=', 'released');
            $personal = (clone $rows)->where('user_id', $a->user_id);
            abort_if($personal->count() >= $ent[$period === 'day' ? 'daily_allowance' : 'monthly_allowance'], 429, 'Practice allowance reached. Your saved work is available in history.');
            foreach (['global' => $rows, 'user' => $personal] as $scope => $q) {
                $total = $q->sum(DB::raw('reserved_cents + actual_cents'));
                abort_if($total + $cost > $cfg[$scope.'_'.$period.'_cents'], 429, 'Coaching budget is currently reserved. Please try again later.');
            }
        }
        DB::table('provider_usage')->updateOrInsert(['attempt_id' => $a->id], ['user_id' => $a->user_id, 'state' => 'reserved', 'created_at' => now(), 'reserved_cents' => $cost, 'actual_cents' => 0]);
    }

    public static function end(string $attempt, bool $completed): void
    {
        DB::table('provider_usage')->where('attempt_id', $attempt)->where('state', 'reserved')->update(['state' => $completed ? 'settled' : 'released', 'reserved_cents' => 0, 'actual_cents' => 0]);
    }
}
