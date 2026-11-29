<?php

namespace Tests;

use App\Learning\Practice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

final class PracticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_four_skill_catalog_and_daily_feedback(): void
    {
        $u = User::create(['email' => 'practice@example.test', 'password' => 'synthetic-pass']);
        $u->forceFill(['profile' => ['adult' => true, 'ai' => true]])->save();
        Sanctum::actingAs($u);
        foreach (['writing', 'speaking', 'listening', 'reading'] as $s) {
            $id = "practice.$s.B1";
            $view = $this->getJson('/api/v1/practice/'.$id)->assertOk()->json();
            $this->assertArrayNotHasKey('answer', $view);
            $this->assertArrayNotHasKey('anchor', $view);
            if ($s === 'speaking') {
                continue;
            }
            $parent = null;
            foreach (['initial', 'retry', 'transfer'] as $phase) {
                $item = Practice::item($id, $phase);
                $answer = $item['answer'] ?? 'Yesterday I go to work.';
                if ($phase === 'initial' && isset($item['options'])) {
                    $answer = current(array_diff($item['options'], [$item['answer']]));
                }
                $result = $this->postJson('/api/v1/attempts', ['request_id' => (string) Str::uuid(), 'phase' => $phase, 'parent_id' => $parent, 'task' => $id, 'answer' => $answer])->assertOk()->assertJsonPath('state', 'completed')->json();
                $this->assertArrayNotHasKey('score', $result['feedback']);
                if ($parent === null) {
                    $parent = $result['id'];
                }
                if ($s === 'writing') {
                    $this->assertSame('Yesterday I went to work.', $result['feedback']['corrected_text']);
                } else {
                    $this->assertStringContainsString($item['stimulus'], $result['feedback']['explanation']);
                }
            }
            if ($s === 'listening') {
                $this->assertSame(Practice::item($id)['stimulus'], $view['caption']);
                $this->assertSame(Practice::item($id, 'transfer')['stimulus'], $view['transfer_item']['caption']);
                $this->assertNotSame($view['caption'], $view['transfer_item']['caption']);
                $this->assertFileExists(public_path($view['audio']));
                $this->assertFileExists(public_path($view['transfer_item']['audio']));
            }
        }
    }
}
