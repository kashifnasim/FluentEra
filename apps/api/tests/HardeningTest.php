<?php

namespace Tests;

use App\Learning\Bank;
use App\Learning\LearningProvider;
use App\Models\User;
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
        $intent = $this->postJson('/api/v1/recordings', ['request_id' => (string) Str::uuid()])->json();
        $file = new UploadedFile(__DIR__.'/Fixtures/since.m4a', 'sample.m4a', 'audio/mp4', null, true);
        $this->learner();
        $this->post($intent['upload'], ['audio' => $file], ['Accept' => 'application/json'])->assertNotFound();
        $this->deleteJson('/api/v1/recordings/'.$intent['id'])->assertNotFound();
        Sanctum::actingAs($one);
        $bad = UploadedFile::fake()->createWithContent('sample.m4a', 'plain text');
        $this->post($intent['upload'], ['audio' => $bad], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->post($intent['upload'], ['audio' => $file], ['Accept' => 'application/json'])->assertOk();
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
}
