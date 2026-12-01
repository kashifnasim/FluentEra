<?php

namespace Tests;

use App\Learning\Bank;
use App\Learning\FixtureCoach;
use App\Learning\LearningProvider;
use App\Models\Recording;
use App\Models\User;
use App\Operations\Subscription;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

final class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function learner(): User
    {
        $user = User::create(['email' => Str::uuid().'@example.test', 'password' => 'synthetic-password']);
        $user->forceFill(['profile' => ['adult' => true, 'ai' => true, 'microphone' => true]])->save();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_refusal_and_invalid_provider_responses_do_not_persist_feedback_or_consume_budget(): void
    {
        $this->learner();
        $provider = $this->mock(LearningProvider::class);
        $provider->shouldReceive('coach')->times(3)->andReturn('not json', '{"refusal":"unable"}', '{"score":99}');
        foreach (range(1, 3) as $index) {
            $this->postJson('/api/v1/attempts', ['request_id' => (string) Str::uuid(), 'phase' => 'initial', 'task' => 'practice.writing.B1', 'answer' => 'Untrusted response'])->assertOk()->assertJsonPath('state', 'failed')->assertJsonPath('feedback', null);
        }
        $this->assertDatabaseMissing('provider_usage', ['state' => 'reserved']);
        $this->assertDatabaseCount('review_items', 0);
    }

    public function test_recording_ownership_invalid_media_and_retention_prune(): void
    {
        $one = $this->learner();
        $file = new UploadedFile(__DIR__.'/Fixtures/since.m4a', 'sample.m4a', 'audio/mp4', null, true);
        $id = (string) Str::uuid();
        $this->post('/api/v1/recordings/'.$id.'/audio', ['audio' => $file], ['Accept' => 'application/json'])->assertNotFound();
        $rec = Recording::create(['user_id' => $one->id, 'request_id' => $id, 'audio' => base64_encode($file->get()), 'expires_at' => now()->addDays(30)]);
        $intent = ['id' => $rec->id];
        $link = $this->getJson('/api/v1/recordings/'.$rec->id.'/link')->assertOk()->json('url');
        $this->get($link)->assertOk();
        $this->get(strtok($link, '?'))->assertForbidden();
        $this->learner();
        $this->getJson('/api/v1/recordings/'.$rec->id.'/link')->assertNotFound();
        $this->deleteJson('/api/v1/recordings/'.$rec->id)->assertNotFound();
        Sanctum::actingAs($one);
        $this->travel(31)->days();
        $this->getJson('/api/v1/recordings/'.$intent['id'].'/link')->assertNotFound();
        $this->artisan('learning:prune')->assertSuccessful();
        $this->assertDatabaseCount('recordings', 0);
    }

    public function test_lower_boundary_is_corroborated_on_fresh_tasks(): void
    {
        $this->learner();
        $run = $this->postJson('/api/v1/assessments')->json();
        $url = '/api/v1/assessments/'.$run['id'];
        foreach ([2, 1, 0] as $index) {
            $item = Bank::item('diagnostic', 'reading', $index);
            $answer = $index === 2 ? array_values(array_diff($item['options'], [$item['answer']]))[0] : $item['answer'];
            $this->postJson("$url/attempts", ['skill' => 'reading', 'item' => $item['id'], 'answer' => $answer])->assertOk();
        }
        $this->postJson("$url/finish")->assertJsonPath('results.reading.range', ['A1', 'A2']);
        foreach (['followup', 'checkpoint'] as $pool) {
            $run = $this->postJson('/api/v1/assessments', ['after' => $run['id'], 'followup' => true])->assertJsonPath('pool', $pool)->json();
            $this->postJson('/api/v1/assessments/'.$run['id'].'/finish')->assertOk();
        }
        $this->postJson('/api/v1/assessments', ['after' => $run['id'], 'followup' => true])->assertConflict();
    }

    public function test_natural_word_order_and_request_conflict(): void
    {
        $this->learner();
        $body = ['request_id' => (string) Str::uuid(), 'phase' => 'initial', 'task' => 'practice.writing.B1', 'answer' => 'Could you tell me where is the station?'];
        $sample = $this->postJson('/api/v1/attempts', $body)->assertOk()->assertJsonPath('feedback.corrected_text', 'Could you tell me where the station is?')->json();
        $this->postJson('/api/v1/attempts', array_merge($body, ['answer' => 'A different submission']))->assertConflict();
        $this->postJson('/api/v1/attempts', array_merge($body, ['request_id' => (string) Str::uuid(), 'phase' => 'transfer', 'parent_id' => $sample['id'], 'answer' => 'Could you tell me where the library is?']))->assertJsonPath('prompt', $sample['feedback']['transfer_prompt'])->assertJsonCount(0, 'feedback.issues');
        $this->assertSame([], FixtureCoach::coach('They wrote “Yesterday I go to work” on the board.', 'Try again.')['issues']);
    }

    public function test_monthly_quota_breaker_and_deleted_account_webhook(): void
    {
        $this->travelTo(Carbon::parse('2026-11-10T09:00:00Z'));
        $user = $this->learner();
        config(['learning.allowance.free' => [2, 1]]);
        $body = ['request_id' => (string) Str::uuid(), 'phase' => 'initial', 'task' => 'practice.writing.A2', 'answer' => 'A synthetic response.'];
        $this->postJson('/api/v1/attempts', $body)->assertOk();
        $this->travel(1)->days();
        $body['request_id'] = (string) Str::uuid();
        $this->postJson('/api/v1/attempts', $body)->assertStatus(429);
        config(['learning.budget.enabled' => false]);
        $this->postJson('/api/v1/attempts', $body)->assertServiceUnavailable();
        $this->deleteJson('/api/v1/me', ['password' => 'synthetic-password'])->assertNoContent();
        Subscription::apply($user->id, 'late-event', now()->getTimestampMs(), CarbonImmutable::now()->addDay(), 'sandbox');
        $this->assertDatabaseCount('entitlements', 0);
    }
}
