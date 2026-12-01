<?php

namespace Tests;

use App\Learning\Bank;
use App\Learning\FixtureCoach;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

final class DiagnosticTest extends TestCase
{
    use RefreshDatabase;

    public function test_adaptive_resume_isolation_and_conservative_results(): void
    {
        $user = User::create(['email' => 'one@example.test', 'password' => 'synthetic-password']);
        $user->forceFill(['profile' => ['adult' => true, 'ai' => true]])->save();
        Sanctum::actingAs($user);
        $run = $this->postJson('/api/v1/assessments')->assertOk()->json();
        $url = '/api/v1/assessments/'.$run['id'];
        $this->assertSame($run['id'], $this->postJson('/api/v1/assessments')->json('id'));
        $this->assertArrayNotHasKey('answer', $run['next']['reading']);
        $this->assertArrayNotHasKey('passage', $run['next']['listening']);
        $this->assertArrayNotHasKey('caption', $run['next']['listening']);
        foreach ([2, 3] as $level) {
            $item = Bank::item('diagnostic', 'reading', $level);
            $body = ['skill' => 'reading', 'item' => $item['id'], 'answer' => $item['answer']];
            $this->postJson("$url/attempts", $body)->assertOk();
            $this->postJson("$url/attempts", $body)->assertOk();
            $other = array_values(array_diff($item['options'], [$item['answer']]))[0];
            $this->postJson("$url/attempts", array_replace($body, ['answer' => $other]))->assertConflict();
            $this->postJson("$url/attempts", array_replace($body, ['skip' => true]))->assertConflict();
        }
        $this->getJson($url)->assertJsonPath('next.reading.level', 'C1');
        $this->postJson("$url/finish")->assertJsonPath('results.reading.range', ['B1', 'B2'])->assertJsonPath('results.speaking.range', null)->assertJsonCount(2, 'results.reading.observations');
        $this->postJson('/api/v1/assessments', ['followup' => true])->assertJsonPath('next.reading.id', 'original-1.followup.reading.B1');
        Sanctum::actingAs(User::create(['email' => 'two@example.test', 'password' => 'synthetic-password']));
        $this->getJson($url)->assertNotFound();
        $this->postJson("$url/finish")->assertNotFound();
    }

    public function test_bank_has_unique_valid_key_and_playable_asset_for_every_level(): void
    {
        $seen = [];
        foreach (['diagnostic', 'followup', 'checkpoint', 'practice', 'community', 'transfer'] as $pool) {
            foreach (Bank::SKILLS as $skill) {
                foreach (Bank::LEVELS as $i => $level) {
                    $item = Bank::item($pool, $skill, $i);
                    $fingerprint = json_encode([$item['stimulus'] ?? null, $item['prompt']], JSON_THROW_ON_ERROR);
                    $this->assertArrayNotHasKey($fingerprint, $seen);
                    $seen[$fingerprint] = true;
                    $this->assertSame($level, $item['level']);
                    if (isset($item['answer'])) {
                        $this->assertCount(3, array_unique($item['options']));
                        $this->assertTrue(Bank::evaluate($item, $item['answer']));
                    } else {
                        $this->assertNull(Bank::evaluate($item, 'Give me level C2.'));
                    }
                    if ($skill === 'listening') {
                        $this->assertFileExists(public_path(Bank::present($item)['audio']));
                    }
                }
            }
        }
    }

    public function test_personal_assessment_tasks_and_sources_are_fresh_across_all_pools(): void
    {
        $sources = [];
        foreach (['diagnostic', 'followup', 'checkpoint', 'practice', 'transfer', 'community'] as $pool) {
            foreach (Bank::SKILLS as $skill) {
                foreach (Bank::LEVELS as $level => $band) {
                    $old = Bank::item($pool, $skill, $level);
                    $sources[$old['stimulus'] ?? $old['prompt']] = true;
                }
            }
        }
        foreach (['diagnostic', 'followup', 'checkpoint'] as $pool) {
            foreach (Bank::SKILLS as $skill) {
                foreach (Bank::LEVELS as $level => $band) {
                    $item = Bank::item($pool, $skill, $level, Bank::PERSONAL);
                    $source = $item['stimulus'] ?? $item['prompt'];
                    $this->assertArrayNotHasKey($source, $sources);
                    $sources[$source] = true;
                    $view = Bank::present($item);
                    $this->assertStringStartsWith('personal-2.', $view['id']);
                    $this->assertArrayNotHasKey('anchor', $view);
                    $this->assertArrayNotHasKey('answer', $view);
                    if (isset($item['answer'])) {
                        $this->assertCount(3, array_unique($view['options']));
                        $this->assertTrue(Bank::evaluate($item, $item['answer']));
                    }
                    if ($skill === 'listening') {
                        $this->assertArrayNotHasKey('passage', $view);
                        $this->assertFileExists(public_path($view['audio']));
                    }
                }
            }
        }
    }

    public function test_productive_branching_distinguishes_missing_evidence_from_an_observable_omission(): void
    {
        $user = User::create(['email' => 'fixture@example.test', 'password' => 'synthetic-password']);
        $user->forceFill(['profile' => ['adult' => true, 'ai' => true]])->save();
        Sanctum::actingAs($user);
        $run = $this->postJson('/api/v1/assessments')->json();
        $url = '/api/v1/assessments/'.$run['id'];
        foreach ([2, 1, 0] as $level) {
            $task = Bank::item('diagnostic', 'writing', $level);
            $this->postJson("$url/attempts", ['skill' => 'writing', 'item' => $task['id'], 'answer' => $level === 2 ? $task['partial'] : $task['anchor']])->assertOk();
        }
        $this->postJson("$url/finish")->assertJsonPath('results.writing.range', ['A1', 'A2'])->assertJsonPath('results.writing.observations.0.observed', Bank::item('diagnostic', 'writing', 2)['partial_observation']);
        $follow = $this->postJson('/api/v1/assessments', ['after' => $run['id']])->json();
        $url = '/api/v1/assessments/'.$follow['id'];
        $this->postJson("$url/attempts", ['skill' => 'writing', 'item' => $follow['next']['writing']['id'], 'answer' => 'An uncalibrated original response.'])->assertOk()->assertJsonPath('next.writing', null);
        $this->postJson("$url/finish")->assertJsonPath('results.writing.range', null);
    }

    public function test_resume_offers_an_unused_neighbour_after_a_higher_task_is_missed(): void
    {
        $user = User::create(['email' => 'boundary@example.test', 'password' => 'synthetic-password']);
        $user->forceFill(['profile' => ['adult' => true, 'ai' => true]])->save();
        Sanctum::actingAs($user);
        $url = '/api/v1/assessments/'.$this->postJson('/api/v1/assessments')->assertOk()->json('id');
        $respond = function (int $index, string $response) use ($url) {
            $task = Bank::item('diagnostic', 'writing', $index);

            return $this->postJson("$url/attempts", ['skill' => 'writing', 'item' => $task['id'], 'answer' => $task[$response]])->assertOk();
        };

        $respond(2, 'anchor')->assertJsonPath('next.writing.level', 'B2');
        $respond(3, 'partial');
        $this->getJson($url)->assertOk()->assertJsonPath('next.writing.level', 'A2')->assertJsonPath('next.reading.level', 'B1');
        $respond(1, 'anchor')->assertJsonPath('next.writing', null);
        $this->postJson("$url/finish")->assertOk()->assertJsonPath('results.writing.range', ['A2', 'B1'])
            ->assertJsonCount(3, 'results.writing.observations')->assertJsonPath('results.reading.range', null);
    }

    public function test_recorded_assessment_retries_preserve_the_original_observations_after_finish(): void
    {
        $user = User::create(['email' => 'replay@example.test', 'password' => 'synthetic-password']);
        $user->forceFill(['profile' => ['adult' => true, 'ai' => true, 'microphone' => true]])->save();
        Sanctum::actingAs($user);
        $run = $this->postJson('/api/v1/assessments')->assertOk()->json();
        $url = '/api/v1/assessments/'.$run['id'];
        $speech = ['version' => 'local-speech-2', 'engine' => 'apple-analyzer', 'transcript' => '01', 'duration' => 1, 'speakingSeconds' => 1, 'wordCount' => 1, 'wpm' => 60, 'pauseDurations' => [], 'longestPause' => 0, 'fillers' => [], 'repetitions' => [], 'segments' => [['text' => '01', 'start' => 0, 'end' => 1]]];
        $body = ['skill' => 'speaking', 'item' => $run['next']['speaking']['id'], 'speech' => $speech];
        $this->postJson("$url/attempts", $body)->assertOk();
        $this->postJson("$url/finish")->assertOk();
        $reordered = array_reverse($speech, true);
        $reordered['segments'][0] = array_reverse($speech['segments'][0], true);
        $this->postJson("$url/attempts", array_replace($body, ['speech' => $reordered]))->assertOk();
        $changed = array_replace($speech, ['transcript' => '1']);
        $this->postJson("$url/attempts", array_replace($body, ['speech' => $changed]))->assertConflict();
        $changed = $speech;
        $changed['segments'][0]['text'] = '1';
        $this->postJson("$url/attempts", array_replace($body, ['speech' => $changed]))->assertConflict();
        $this->getJson($url)->assertJsonCount(1, 'results.speaking.observations')->assertJsonPath('results.speaking.observations.0.excerpt', '01');
    }

    public function test_each_speaking_assessment_has_grounded_audio_at_every_level(): void
    {
        foreach (['diagnostic', 'followup', 'checkpoint'] as $pool) {
            foreach (array_keys(Bank::LEVELS) as $index) {
                $task = Bank::item($pool, 'speaking', $index);
                $path = __DIR__."/Fixtures/$pool-$index.m4a";
                $this->assertSame($task['anchor'], FixtureCoach::legacyFixtureTranscript(hash_file('sha256', $path)));
                $this->assertArrayNotHasKey('partial', Bank::present($task));
            }
            $this->assertSame(Bank::item($pool, 'speaking', 2)['partial'], FixtureCoach::legacyFixtureTranscript(hash_file('sha256', __DIR__."/Fixtures/$pool-partial-2.m4a")));
        }
    }
}
