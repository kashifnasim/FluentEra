<?php

namespace App\Learning;

use App\Models\User;

final class FixtureProvider implements LearningProvider
{
    public function coach(User $user, string $key, string $text, array $context): string
    {
        $feedback = FixtureCoach::coach($text, $context['transfer']);
        $feedback['framework'] = $context['framework'] ?? null;
        if (! empty($context['timing']['pauseDurations'])) {
            $feedback['evidence_limitations'][] = 'The recording contains quieter intervals. Listen for where a pause helps separate ideas.';
        }

        return json_encode($feedback, JSON_THROW_ON_ERROR);
    }

    public static function matchesReference(array $task, string $response): ?bool
    {
        return match (trim($response)) {
            $task['anchor'] => true,
            $task['partial'] => false,
            default => null,
        };
    }

    public function assess(User $user, string $key, array $item, string $text): array
    {
        $met = self::matchesReference($item, $text);

        return ['met' => $met, 'observation' => match ($met) {
            true => 'Matched the task-specific synthetic reference response.',
            false => $item['partial_observation'],
            null => 'The fixture cannot evaluate this response.',
        }, 'excerpt' => mb_substr($text, 0, 240), 'provider' => 'fixture-1'];
    }

    public function lessons(User $user, string $key, array $context): array
    {
        return []; // The fixture planner uses its versioned original item banks.
    }
}
