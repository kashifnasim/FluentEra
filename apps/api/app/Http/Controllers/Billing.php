<?php

namespace App\Http\Controllers;

use App\Operations\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final class Billing
{
    public function status(Request $r)
    {
        return Subscription::state($r->user());
    }

    public function fixture(Request $r)
    {
        abort_unless(app()->environment(['local', 'testing']) && config('learning.billing') === 'fixture', 404);
        $v = $r->validate(['action' => 'required|in:subscribe,end', 'request_id' => 'required|uuid']);
        $now = CarbonImmutable::now();
        Subscription::apply($r->user()->id, $v['request_id'], $now->getTimestampMs(), $v['action'] === 'subscribe' ? $now->addMonthNoOverflow() : $now, 'fixture');

        return Subscription::state($r->user());
    }

    public function webhook(Request $r)
    {
        $auth = config('learning.sandbox_webhook');
        abort_unless(config('learning.billing') === 'sandbox' && is_string($auth) && strlen($auth) >= 24 && hash_equals($auth, (string) $r->header('Authorization')), 403);
        $v = $r->validate(['event.id' => 'required|string|max:100', 'event.app_id' => 'required|string', 'event.app_user_id' => 'required|uuid', 'event.environment' => 'required|in:SANDBOX', 'event.store' => 'required|in:TEST_STORE,APP_STORE', 'event.product_id' => 'required|string', 'event.entitlement_ids' => 'required|array', 'event.type' => 'required|string', 'event.event_timestamp_ms' => 'required|integer|min:1', 'event.expiration_at_ms' => 'required|integer|min:1']);
        $e = $v['event'];
        abort_unless(config('learning.sandbox_app') === $e['app_id'] && config('learning.product') === $e['product_id'] && in_array('plus', $e['entitlement_ids'], true), 422);
        if (in_array($e['type'], ['INITIAL_PURCHASE', 'RENEWAL', 'UNCANCELLATION', 'CANCELLATION', 'EXPIRATION'], true)) {
            $now = CarbonImmutable::now();
            $expiry = CarbonImmutable::createFromTimestampMsUTC($e['expiration_at_ms']);
            abort_if($e['event_timestamp_ms'] > $now->addMinutes(5)->getTimestampMs(), 422);
            if ($e['type'] === 'EXPIRATION') {
                $expiry = $expiry->min($now);
            }
            Subscription::apply($e['app_user_id'], $e['id'], $e['event_timestamp_ms'], $expiry, 'sandbox');
        }

        return response()->noContent();
    }
}
