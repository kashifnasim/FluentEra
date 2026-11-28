<?php

namespace Tests;

use App\Learning\Planner;
use App\Models\ReviewItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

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
