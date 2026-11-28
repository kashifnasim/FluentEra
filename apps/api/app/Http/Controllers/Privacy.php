<?php

namespace App\Http\Controllers;

use App\Models\AssessmentRun;
use App\Models\Attempt;
use App\Models\DailyPlan;
use App\Models\Recording;
use App\Models\ReviewItem;
use App\Models\User;
use App\Operations\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class Privacy
{
    public function export(Request $r)
    {
        $u = $r->user();

        return response()->streamDownload(function () use ($u) {
            $header = ['version' => 1, 'exported_at' => now(), 'email' => $u->email, 'profile' => $u->settings(), 'entitlement' => Subscription::state($u)];
            echo substr(json_encode($header, JSON_THROW_ON_ERROR), 0, -1);
            $sets = ['assessments' => AssessmentRun::class, 'attempts' => Attempt::class, 'plans' => DailyPlan::class, 'patterns' => ReviewItem::class, 'recordings' => Recording::class];
            foreach ($sets as $key => $model) {
                echo ',"'.$key.'":[';
                $first = true;
                foreach ($model::where('user_id', $u->id)->lazyById(1) as $row) {
                    $data = $row->toArray();
                    if ($row instanceof Recording) {
                        if (! $row->audio || $row->expires_at?->isPast()) {
                            continue;
                        }
                        $data['aac_base64'] = $row->audio;
                    }
                    echo ($first ? '' : ',').json_encode($data, JSON_THROW_ON_ERROR);
                    $first = false;
                }
                echo ']';
            }
            $reviews = DB::table('review_answers')->join('review_items', 'review_items.id', '=', 'review_id')->where('review_items.user_id', $u->id)->get(['prompt_id', 'met', 'review_answers.created_at']);
            echo ',"reviews":'.json_encode($reviews, JSON_THROW_ON_ERROR).'}';
        }, 'fluentera-export.json', ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']);
    }

    public function delete(Request $r)
    {
        $r->validate(['password' => 'required|string|max:72']);
        DB::transaction(function () use ($r) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless(Hash::check($r->input('password'), $user->password), 403, 'Re-enter your passphrase to delete your account.');
            DB::table('provider_usage')->where('user_id', $user->id)->where('state', 'reserved')->update(['state' => 'released', 'reserved_cents' => 0]);
            $user->tokens()->delete();
            $user->delete();
        }, 3);

        return response()->noContent();
    }
}
