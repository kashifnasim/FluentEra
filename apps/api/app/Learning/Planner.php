<?php

namespace App\Learning;

use App\Models\AssessmentRun;
use App\Models\Attempt;
use App\Models\DailyPlan;
use App\Models\ReviewItem;
use App\Models\User;
use App\Operations\Subscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Planner
{
    private static function skillRanks(Collection $assessments): array
    {
        $ranks = array_fill_keys(Bank::SKILLS, -1);
        foreach ($assessments->reverse() as $run) {
            $results = $run->results;
            $evidence = $run->evidence;
            foreach (Bank::SKILLS as $skill) {
                $level = $results[$skill]['range'][0] ?? null;
                if ($level !== null) {
                    $ranks[$skill] = array_search($level, Bank::LEVELS, true);
                } elseif (in_array(false, array_column($evidence[$skill] ?? [], 'skipped'), true)) {
                    // A fresh but inconclusive response calls for provisional practice.
                    $ranks[$skill] = -1;
                }
            }
        }

        return $ranks;
    }

    public static function today(User $actor, bool $light): array
    {
        return DB::transaction(function () use ($actor, $light) {
            $user = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $p = $user->settings();
            abort_unless($p['adult'], 403);
            $day = now($p['timezone']);
            $date = $day->toDateString();
            $plan = DailyPlan::where('user_id', $user->id)->where('local_date', $date)->first();
            $finished = AssessmentRun::where('user_id', $user->id)->where('learning_provider', config('learning.provider'))->where('bank_edition', Bank::assessmentEdition())->whereNotNull('finished_at')->latest('finished_at')->orderByDesc('id');
            if ($plan) {
                $latest = $finished->first(['id', 'pool', 'finished_at']);
            } else {
                $assessments = $finished->get();
                $latest = $assessments->first();
                $ranks = self::skillRanks($assessments);
                $baseline = $assessments->firstWhere('pool', 'diagnostic');
                $baselineDay = $baseline?->finished_at->copy()->setTimezone($p['timezone'])->startOfDay();
                $elapsed = $baselineDay ? (int) $baselineDay->diffInDays($day->copy()->startOfDay(), false) : null;
                $rotation = $day->dayOfYear;
                $ordered = Bank::SKILLS;
                usort($ordered, function ($a, $b) use ($ranks, $rotation, $p) {
                    $priority = fn ($s) => [$ranks[$s], stripos($p['goal'], $s) !== false ? 0 : 1, (array_search($s, Bank::SKILLS, true) + $rotation) % 4];

                    return $priority($a) <=> $priority($b);
                });
                $featured = Bank::SKILLS[$rotation % 4];
                $skills = array_values(array_unique(array_merge([$ordered[0], $featured], $ordered)));
                $pool = $rotation % 2 ? 'community' : 'practice';
                $tasks = [];
                $levels = [];
                $target = (int) array_search($p['target'], Bank::LEVELS, true);
                foreach ($skills as $s) {
                    $level = Bank::LEVELS[min($target, $ranks[$s] < 0 ? 2 : $ranks[$s] + 1)];
                    $levels[$s] = $level;
                    $session = max(0, $elapsed ?? $rotation) % 14;
                    $writingSlot = $elapsed > 0 && $session === 1 ? TrialWriting::PASS_ON_NEWS : $session;
                    $tasks[] = match ($s) {
                        'speaking' => Workshop::scheduled($rotation, $elapsed, $user->id.$date),
                        'writing' => "writing.$writingSlot.$level",
                        default => $elapsed > 0 ? "briefing.$session.$s.$level" : "$pool.$s.$level",
                    };
                }
                $review = null;
                foreach (ReviewItem::where('user_id', $user->id)->where('due', '<=', $date)->orderBy('due')->orderBy('id')->get() as $dueItem) {
                    $review = Review::prompt($dueItem);
                    if ($review) {
                        break;
                    }
                }
                $id = (string) Str::uuid7();
                $lessons = null;
                if (config('learning.provider') === 'openai' && $p['ai'] && $p['external_ai'] && Subscription::isOwner($user)) {
                    $lessons = DailyLessons::generate($user, $date, $tasks, $levels);
                    $tasks = array_map(fn ($skill) => "day.$id.$skill", $skills);
                }
                $plan = DailyPlan::create(['id' => $id, 'lessons' => $lessons, 'review' => $review, 'user_id' => $user->id, 'local_date' => $date, 'timezone' => $p['timezone'], 'minutes' => $p['minutes'], 'tasks' => $tasks]);
            }
            $minutes = $light ? 15 : $p['minutes'];
            if (! $light && $plan->minutes !== $minutes) {
                $plan->update(['minutes' => $minutes]);
            }
            $ids = array_slice($plan->tasks, 0, $minutes === 15 ? 3 : 4);
            $completed = Attempt::where('user_id', $user->id)->where('plan_id', $plan->id)->where('phase', 'initial')->where('state', 'completed')->pluck('task')->all();
            $samples = Attempt::where('user_id', $user->id)->where('plan_id', $plan->id)->orderByDesc('created_at')->orderByDesc('id')->get()->unique('task')->keyBy('task');
            $tasks = [];
            $review = $plan->review;
            if ($review) {
                $item = ReviewItem::where('user_id', $user->id)->find($review['id']);
                $done = DB::table('review_answers')->where('review_id', $review['id'])->where('prompt_id', $review['prompt_id'])->exists();
                if (($item && ! $item->withdrawn_at) || $done) {
                    $review['done'] = $done;
                    $review['recurring'] = count($item?->sources ?? []) > 1;
                } else {
                    $review = null;
                }
            }
            $reviewMinutes = $review ? 3 : 0;
            $practiceMinutes = $minutes - $reviewMinutes;
            $base = intdiv($practiceMinutes - 3, count($ids));
            $remainder = ($practiceMinutes - 3) % count($ids);
            foreach ($ids as $i => $id) {
                $task = Practice::present($id, $user, $plan);
                $task['prompt'] = Practice::prompt($task, $p);
                $tasks[] = $task + ['minutes' => $base + ($i === 0 ? $remainder + 3 : 0), 'done' => in_array($id, $completed, true), 'skipped' => in_array($id, $plan->skipped ?? [], true) && ! in_array($id, $completed, true), 'latest_attempt' => $samples->get($id)?->id];
            }

            $due = $latest && $latest->pool !== 'checkpoint' && ($latest->finished_at->copy()->addWeeks(2)->isPast() || Attempt::where('user_id', $user->id)->where('created_at', '>', $latest->finished_at)->where('phase', 'initial')->where('state', 'completed')->distinct()->count('task') >= 6);

            return ['has_baseline' => (bool) $latest, 'review' => $review, 'review_minutes' => $reviewMinutes, 'reassess_after' => $due ? $latest->id : null, 'id' => $plan->id, 'local_date' => $date, 'minutes' => $minutes, 'tasks' => $tasks, 'goal' => $p['goal'], 'interests' => $p['interests']];
        });
    }
}
