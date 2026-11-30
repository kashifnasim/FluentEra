<?php

namespace Tests;

use App\Learning\Bank;
use App\Learning\Planner;
use App\Learning\Practice;
use App\Models\ReviewItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;

final class PlannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_date_duration_and_weekly_coverage(): void
    {
        $u = User::create(['email' => 'planner@example.test', 'password' => 'synthetic-pass']);
        $u->forceFill(['profile' => ['adult' => true, 'ai' => true, 'timezone' => 'America/Edmonton', 'minutes' => 20]])->save();
        $skills = [];
        for ($i = 0; $i < 7; $i++) {
            $this->travelTo(Carbon::parse('2026-11-01T02:00:00Z')->addDays($i));
            $p = Planner::today($u, false);
            $l = Planner::today($u, true);
            if (! $i) {
                $this->assertSame('2026-10-31', $p['local_date']);
            }
            $this->assertSame($p['id'], $l['id']);
            $this->assertSame(15, array_sum(array_column($l['tasks'], 'minutes')));
            $this->assertSame(20, array_sum(array_column($p['tasks'], 'minutes')));
            $skills = array_merge($skills, array_column($l['tasks'], 'skill'));
        }$this->assertCount(4, array_unique($skills));
        $this->assertDatabaseCount('daily_plans', 7);
    }

    public function test_trial_material_varies_by_day_and_reopens_with_the_same_key_and_transfer(): void
    {
        foreach (Bank::LEVELS as $level) {
            foreach (['reading', 'listening', 'writing'] as $skill) {
                $openings = [];
                foreach (range(0, 13) as $day) {
                    $id = $skill === 'writing' ? "writing.$day.$level" : "briefing.$day.$skill.$level";
                    $initial = Practice::item($id);
                    $fresh = Practice::item($id, 'transfer');
                    $this->assertSame($initial['transfer'], $fresh['prompt']);
                    $this->assertNotSame($initial['prompt'], $fresh['prompt']);
                    $openings[] = $initial['stimulus'] ?? $initial['prompt'];
                    if ($skill !== 'writing') {
                        $public = Practice::present($id);
                        $this->assertArrayNotHasKey('answer', $public);
                        $this->assertArrayNotHasKey('rationale', $public);
                        $this->assertStringContainsString($initial['rationale'], Practice::comprehension($initial, $initial['answer'])['explanation']);
                        $this->assertSame($initial['stimulus'], $public[$skill === 'reading' ? 'passage' : 'caption']);
                        $this->assertCount(3, array_unique($initial['options']));
                        $this->assertTrue(Bank::evaluate($initial, $initial['answer']));
                        $this->assertCount(1, array_filter($fresh['options'], fn ($answer) => Bank::evaluate($fresh, $answer)));
                    }
                }
                $this->assertCount(14, array_unique($openings));
            }
        }
    }

    public function test_post_baseline_curriculum_survives_dst_and_reopens_the_same_workshop(): void
    {
        $user = User::create(['email' => 'trial@example.test', 'password' => 'synthetic-pass']);
        $user->forceFill(['profile' => ['adult' => true, 'ai' => true, 'timezone' => 'America/Edmonton', 'minutes' => 20]])->save();
        Sanctum::actingAs($user);
        $start = Carbon::parse('2026-10-29 21:30', 'America/Edmonton');
        $this->travelTo($start);
        $this->getJson('/api/v1/daily-plans/today')->assertJsonPath('has_baseline', false);
        $id = $this->postJson('/api/v1/assessments')->assertOk()->json('id');
        $this->postJson("/api/v1/assessments/$id/finish")->assertOk();
        $this->getJson('/api/v1/daily-plans/today')->assertJsonPath('has_baseline', true);
        foreach ([11, 12, 8, 9, 2, 10, 7, 0, 1, 6, 4, 5, 3] as $offset => $index) {
            $this->travelTo($start->copy()->addDays($offset + 1));
            $plan = $this->getJson('/api/v1/daily-plans/today')->assertOk()->json();
            $speaking = collect($plan['tasks'])->firstWhere('skill', 'speaking');
            $this->assertMatchesRegularExpression($index === 7 ? '/^workshop\.7\.[0-9a-f]{16}$/' : "/^workshop\\.$index$/", $speaking['id']);
            $item = Practice::item($speaking['id']);
            $this->assertSame($item['prompt'], $speaking['prompt']);
            $this->assertNotSame($item['prompt'], $item['transfer']);
            $this->assertSame($plan, $this->getJson('/api/v1/daily-plans/today')->json());
        }
    }

    #[TestWith([0])]
    #[TestWith([1])]
    public function test_partial_reassessment_changes_only_the_skills_with_new_responses(int $daysBetween): void
    {
        $user = User::create(['email' => 'partial@example.test', 'password' => 'synthetic-pass']);
        $user->forceFill(['profile' => ['adult' => true, 'ai' => true, 'target' => 'C2']])->save();
        Sanctum::actingAs($user);
        $this->freezeTime();
        $baseline = $this->postJson('/api/v1/assessments')->assertOk()->json('id');
        foreach (['reading', 'listening', 'writing'] as $skill) {
            foreach ([2, 3, 4] as $level) {
                $item = Bank::item('diagnostic', $skill, $level);
                $this->postJson("/api/v1/assessments/$baseline/attempts", ['skill' => $skill, 'item' => $item['id'], 'answer' => $item['answer'] ?? $item['anchor']])->assertOk();
            }
        }
        $this->postJson("/api/v1/assessments/$baseline/finish")->assertJsonPath('results.reading.range', ['B2', 'C1']);
        $this->travel($daysBetween)->days();
        $followup = $this->postJson('/api/v1/assessments', ['after' => $baseline])->assertOk()->json();
        $url = '/api/v1/assessments/'.$followup['id'];
        $this->postJson("$url/attempts", ['skill' => 'reading', 'item' => $followup['next']['reading']['id'], 'skip' => true])->assertOk();
        $this->postJson("$url/attempts", ['skill' => 'writing', 'item' => $followup['next']['writing']['id'], 'answer' => 'An independent response outside the fixture rubric.'])->assertOk();
        $this->postJson("$url/finish")->assertOk()->assertJsonPath('results.reading.range', null)
            ->assertJsonPath('results.listening.range', null)->assertJsonPath('results.writing.range', null);
        $plan = $this->getJson('/api/v1/daily-plans/today')->assertOk()->json();
        $levels = array_column($plan['tasks'], 'level', 'skill');
        $this->assertSame('C1', $levels['reading']);
        $this->assertSame('C1', $levels['listening']);
        $this->assertSame('B1', $levels['writing']);
        $this->assertSame($plan['id'], $this->getJson('/api/v1/daily-plans/today')->json('id'));
        $history = $this->getJson('/api/v1/me/history')->assertOk()->json('assessments');
        $this->assertSame([$baseline, $followup['id']], array_column($history, 'id'));
    }

    public function test_repeated_practice_does_not_advance_review_or_levels(): void
    {
        $u = User::create(['email' => 'review@example.test', 'password' => 'synthetic-pass']);
        $u->forceFill(['profile' => ['adult' => true, 'ai' => true]])->save();
        Sanctum::actingAs($u);
        foreach (['A2', 'A2', 'B1'] as $level) {
            $this->postJson('/api/v1/attempts', ['task' => "practice.writing.$level", 'phase' => 'initial', 'request_id' => (string) Str::uuid(), 'answer' => 'I have lived here since three years.'])->assertOk();
        }
        $this->assertCount(2, ReviewItem::first()->sources);
        $this->assertDatabaseCount('assessment_runs', 0);
        $this->getJson('/api/v1/reviews')->assertJsonCount(0, 'reviews');
        $this->travel(1)->days();
        $prompt = $this->getJson('/api/v1/reviews')->json('reviews.0');
        $body = ['prompt_id' => $prompt['prompt_id'], 'answer' => 'for'];
        $url = '/api/v1/reviews/'.$prompt['id'];
        $this->postJson($url, $body)->assertOk();
        $this->postJson($url, $body)->assertOk();
        $this->assertSame(1, ReviewItem::first()->stage);
        $this->assertDatabaseCount('review_answers', 1);
        $this->travel(3)->days();
        $this->assertNotSame($prompt['prompt_id'], $this->getJson('/api/v1/reviews')->json('reviews.0.prompt_id'));
    }

    public function test_due_review_fits_the_time_budget_and_skipping_records_no_evidence(): void
    {
        $u = User::create(['email' => 'agenda@example.test', 'password' => 'synthetic-password']);
        $u->forceFill(['profile' => ['adult' => true, 'minutes' => 20]])->save();
        Sanctum::actingAs($u);
        ReviewItem::create(['user_id' => $u->id, 'pattern' => 'since_duration', 'sources' => [], 'due' => now()->toDateString()]);
        $plan = $this->getJson('/api/v1/daily-plans/today')->assertOk()->json();
        $this->assertSame(20, $plan['review_minutes'] + array_sum(array_column($plan['tasks'], 'minutes')));
        $review = $plan['review'];
        $this->postJson('/api/v1/reviews/'.$review['id'], ['prompt_id' => $review['prompt_id'], 'answer' => 'for'])->assertOk();
        $task = collect($plan['tasks'])->firstWhere('skill', 'speaking')['id'];
        $this->postJson('/api/v1/daily-plans/'.$plan['id'].'/skip', ['task' => $task])->assertNoContent();
        $fresh = $this->getJson('/api/v1/daily-plans/today')->assertJsonPath('review.done', true)->json();
        $this->assertTrue(collect($fresh['tasks'])->firstWhere('id', $task)['skipped']);
        $this->assertDatabaseCount('attempts', 0);
    }
}
