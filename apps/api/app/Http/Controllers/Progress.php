<?php

namespace App\Http\Controllers;

use App\Learning\Planner;
use App\Learning\Review;
use App\Models\AssessmentRun;
use App\Models\Attempt;
use App\Models\DailyPlan;
use App\Models\ReviewItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Progress
{
    public function today(Request $r)
    {
        return Planner::today($r->user(), $r->boolean('light'));
    }

    public function skip(Request $r, string $id)
    {
        $value = $r->validate(['task' => 'required|string|max:128']);
        DB::transaction(function () use ($r, $id, $value) {
            $plan = DailyPlan::where('user_id', $r->user()->id)->lockForUpdate()->findOrFail($id);
            abort_unless(in_array($value['task'], $plan->tasks, true), 422, 'Choose a task from your plan.');
            $plan->update(['skipped' => array_values(array_unique([...($plan->skipped ?? []), $value['task']]))]);
        });

        return response()->noContent();
    }

    public function queue(Request $r)
    {
        $rows = ReviewItem::where('user_id', $r->user()->id)->where('due', '<=', now($r->user()->settings()['timezone'])->toDateString())->orderBy('due')->get();

        return ['reviews' => $rows->map(fn ($item) => Review::prompt($item))->filter()->values()];
    }

    public function review(Request $r, string $id)
    {
        $v = $r->validate(['prompt_id' => 'required|string|max:80', 'answer' => 'required|string|max:120']);

        return DB::transaction(function () use ($r, $id, $v) {
            $item = ReviewItem::where('user_id', $r->user()->id)->lockForUpdate()->findOrFail($id);

            return Review::submit($item, $v['prompt_id'], $v['answer'], $r->user()->settings()['timezone']);
        });
    }

    public function history(Request $r)
    {
        $page = Attempt::where('user_id', $r->user()->id)->orderByDesc('created_at')->orderByDesc('id')->cursorPaginate(12);
        $runs = AssessmentRun::where('user_id', $r->user()->id)->whereNotNull('finished_at')->orderBy('finished_at')->orderBy('id')->get(['id', 'finished_at', 'results', 'learning_provider', 'bank_edition']);

        return ['samples' => collect($page->items())->map(fn ($a) => Attempts::view($a)), 'cursor' => $page->nextCursor()?->encode(), 'assessments' => $runs,
            'patterns' => ReviewItem::where('user_id', $r->user()->id)->whereNull('withdrawn_at')->get()->map(fn ($q) => ['pattern' => $q->pattern, 'sources' => $q->sources, 'due' => $q->due, 'stage' => $q->stage]),
            'reviews' => DB::table('review_answers')->join('review_items', 'review_items.id', '=', 'review_answers.review_id')->where('review_items.user_id', $r->user()->id)->orderByDesc('review_answers.created_at')->limit(20)->get(['prompt_id', 'met', 'review_answers.created_at'])];
    }
}
