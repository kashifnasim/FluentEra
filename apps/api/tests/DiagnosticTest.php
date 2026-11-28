<?php

namespace Tests;

use App\Learning\Bank;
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
        foreach ([2, 3] as $level) {
            $item = Bank::item('diagnostic', 'reading', $level);
            $body = ['skill' => 'reading', 'item' => $item['id'], 'answer' => $item['answer']];
            $this->postJson("$url/attempts", $body)->assertOk();
            $this->postJson("$url/attempts", $body)->assertOk();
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
        foreach (['diagnostic', 'followup', 'practice'] as $pool) {
            foreach (Bank::SKILLS as $skill) {
                foreach (Bank::LEVELS as $i => $level) {
                    $item = Bank::item($pool, $skill, $i);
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
}
