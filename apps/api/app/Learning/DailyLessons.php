<?php

namespace App\Learning;

use App\Models\DailyPlan;
use App\Models\ReviewItem;
use App\Models\User;

final class DailyLessons
{
    public static function generate(User $user, string $date, array $seeds, array $levels): array
    {
        $profile = $user->settings();
        $speaking = current(array_filter($seeds, fn ($id) => str_starts_with($id, 'workshop.')));
        $technique = Practice::item($speaking);
        $recent = [];
        $history = DailyPlan::where('user_id', $user->id)->where('local_date', '<', $date)->whereNotNull('lessons')->latest('local_date')->limit(3)->get(['lessons']);
        foreach ($history as $plan) {
            foreach ($plan->lessons as $skill => $lesson) {
                foreach (['initial', 'transfer'] as $phase) {
                    $activity = $lesson[$phase];
                    $recent[$skill][] = AiContract::activityOpening($activity['stimulus'] ?? $activity['prompt']);
                }
            }
        }
        $context = ['recent_activities' => $recent, 'date' => $date, 'practice_levels' => $levels, 'goal' => $profile['goal'], 'interests' => $profile['interests'],
            'speaking_technique' => $technique['descriptor'], 'speaking_prompt' => $technique['prompt'], 'model_sentence' => $technique['example'],
            'picture_description' => $technique['picture'] ? 'Park bench with a yellow bag and a bicycle beside it.' : null,
            'review_patterns' => ReviewItem::where('user_id', $user->id)->whereNull('withdrawn_at')->orderBy('due')->limit(6)->pluck('pattern')->all()];
        try {
            $content = app(LearningProvider::class)->lessons($user, $date, $context);
        } catch (\UnexpectedValueException) {
            abort(503, 'New exercises could not be prepared. Try again.');
        }
        $result = [];
        foreach ($seeds as $seed) {
            $base = Practice::item($seed);
            $skill = $base['skill'];
            $entry = $content[$skill];
            if (! empty($base['story_words'])) {
                // Keep the scheduled activity usable if the model loses a required story word.
                foreach ($base['story_words'] as $word) {
                    if (! preg_match('/\b'.preg_quote($word, '/').'\b/iu', $entry['prompt'])) {
                        $entry = ['prompt' => $base['prompt'], 'transfer' => $base['transfer']];
                        break;
                    }
                }
            }
            $result[$skill] = ['level' => $levels[$skill], 'descriptor' => $base['descriptor'], 'skill' => $skill];
            if (isset($entry['initial'])) {
                foreach ($entry as $phase => $item) {
                    $result[$skill][$phase] = ['prompt' => $item['question'], 'stimulus' => $item['passage'], 'options' => $item['options'], 'answer' => $item['answer']];
                }
            } else {
                $result[$skill]['initial'] = ['prompt' => $entry['prompt']] + array_intersect_key($base, array_flip(['example', 'model_audio', 'picture']));
                $result[$skill]['transfer'] = ['prompt' => $entry['transfer']];
            }
        }

        return $result;
    }

    public static function item(string $id, string $phase, ?User $owner, ?DailyPlan $plan): array
    {
        abort_unless($owner && preg_match('/^day\.([a-f0-9-]{36})\.(speaking|writing|listening|reading)$/D', $id, $m), 404);
        $plan ??= DailyPlan::where('user_id', $owner->id)->findOrFail($m[1]);
        abort_unless($plan->id === $m[1] && $plan->user_id === $owner->id && isset($plan->lessons[$m[2]]), 404);
        $lesson = $plan->lessons[$m[2]];

        return ['id' => $id, 'skill' => $lesson['skill'], 'descriptor' => $lesson['descriptor'], 'level' => $lesson['level'], 'transfer' => $lesson['transfer']['prompt']]
            + $lesson[$phase === 'transfer' ? 'transfer' : 'initial'];
    }
}
