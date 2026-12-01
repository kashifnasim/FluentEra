<?php

namespace App\Operations;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class Subscription
{
    public static function isOwner(User $user): bool
    {
        return app()->environment(['local', 'testing']) && config('learning.billing') === 'personal'
            && $user->email_verified_at !== null && $user->id === config('learning.owner_id');
    }

    public static function state(User $user): array
    {
        $row = DB::table('entitlements')->where('user_id', $user->id)->where('source', config('learning.billing'))->first();
        $active = $row && CarbonImmutable::parse($row->expires_at)->isFuture();
        $tier = $active ? 'subscriber' : 'free';

        $owner = self::isOwner($user);
        $allowance = $owner ? 'subscriber' : $tier;

        return ['account_id' => $user->id, 'mode' => config('learning.billing'), 'tier' => $owner ? 'owner' : $tier, 'expires_at' => $row?->expires_at, 'daily_allowance' => config("learning.allowance.$allowance.0"), 'monthly_allowance' => config("learning.allowance.$allowance.1")];
    }

    public static function apply(string $userId, string $eventId, int $when, CarbonImmutable $expiry, string $source): void
    {
        DB::transaction(function () use ($userId, $eventId, $when, $expiry, $source) {
            $user = User::whereKey($userId)->lockForUpdate()->first();
            if (! $user) {
                return;
            } // Deletion wins over delayed events.
            if (! DB::table('billing_events')->insertOrIgnore(['id' => $source.'.'.$eventId, 'user_id' => $userId, 'created_at' => now()])) {
                return;
            }
            $row = DB::table('entitlements')->where('user_id', $userId)->first();
            if ($row && $row->source === $source && ($row->event_ms > $when || ($row->event_ms === $when && CarbonImmutable::parse($row->expires_at)->lte($expiry)))) {
                return;
            }
            DB::table('entitlements')->updateOrInsert(['user_id' => $userId], ['source' => $source, 'event_ms' => $when, 'expires_at' => $expiry->utc()]);
        });
    }
}
