<?php

namespace Tests;

use App\Jobs\CoachAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

final class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private function learner(): User
    {
        $u = User::create(['email' => Str::uuid().'@example.test', 'password' => 'synthetic-password']);
        $u->forceFill(['profile' => ['ai' => true, 'adult' => true]])->save();
        Sanctum::actingAs($u);

        return $u;
    }

    private function body(): array
    {
        return ['task' => 'practice.writing.B1', 'phase' => 'initial', 'request_id' => (string) Str::uuid(), 'answer' => 'A synthetic response.'];
    }

    public function test_reservations_idempotency_failure_export_and_deletion(): void
    {
        $u = $this->learner();
        Queue::fake();
        config(['learning.budget.global_day_cents' => 1]);
        $data = $this->body();
        $a = $this->postJson('/api/v1/attempts', $data)->assertOk()->json('id');
        $this->postJson('/api/v1/attempts', $data)->assertOk();
        $this->postJson('/api/v1/attempts', $this->body())->assertStatus(429);
        $this->assertDatabaseCount('attempts', 1);
        $job = new CoachAttempt($a);
        $job->failed(null);
        $this->assertDatabaseHas('provider_usage', ['state' => 'released', 'reserved_cents' => 0]);
        $this->postJson('/api/v1/attempts/'.$a.'/recover')->assertOk();
        $job->handle();
        $job->handle();
        $this->assertDatabaseHas('provider_usage', ['state' => 'settled', 'actual_cents' => 0]);
        $export = json_decode($this->get('/api/v1/me/export')->assertOk()->streamedContent(), true);
        $this->assertSame($data['answer'], $export['attempts'][0]['response']);
        $this->assertArrayNotHasKey('password', $export);
        $this->deleteJson('/api/v1/me', ['password' => 'wrong'])->assertForbidden();
        $this->deleteJson('/api/v1/me', ['password' => 'synthetic-password'])->assertNoContent();
        $job->handle();
        $this->assertDatabaseCount('attempts', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('provider_usage', ['user_id' => null, 'attempt_id' => null]);
    }

    public function test_entitlement_authenticity_expiry_and_stale_events(): void
    {
        $u = $this->learner();
        $this->getJson('/api/v1/entitlements')->assertJsonPath('tier', 'free');
        $this->postJson('/api/v1/billing/fixture', ['action' => 'subscribe', 'request_id' => (string) Str::uuid()])->assertJsonPath('tier', 'subscriber');
        $this->travel(32)->days();
        $this->getJson('/api/v1/entitlements')->assertJsonPath('tier', 'free');
        config(['learning.billing' => 'sandbox', 'learning.sandbox_webhook' => str_repeat('x', 32), 'learning.sandbox_app' => 'local-test']);
        $this->postJson('/api/v1/billing/fixture')->assertNotFound();
        $url = '/api/v1/billing/sandbox/webhook';
        $this->postJson($url)->assertForbidden();
        $e = ['id' => 'a', 'app_id' => 'local-test', 'app_user_id' => $u->id, 'environment' => 'SANDBOX', 'product_id' => 'fluentera_monthly', 'store' => 'TEST_STORE', 'entitlement_ids' => ['plus'], 'type' => 'RENEWAL', 'event_timestamp_ms' => now()->getTimestampMs(), 'expiration_at_ms' => now()->addDay()->getTimestampMs()];
        $this->withHeader('Authorization', str_repeat('x', 32))->postJson($url, ['event' => $e])->assertNoContent();
        $this->postJson($url, ['event' => $e])->assertNoContent();
        $e['id'] = 'b';
        $e['type'] = 'EXPIRATION';
        $e['event_timestamp_ms'] -= 1000;
        $this->postJson($url, ['event' => $e])->assertNoContent();
        $this->getJson('/api/v1/entitlements')->assertJsonPath('tier', 'subscriber');
        $e['environment'] = 'PRODUCTION';
        $this->postJson($url, ['event' => $e])->assertUnprocessable();
    }
}
