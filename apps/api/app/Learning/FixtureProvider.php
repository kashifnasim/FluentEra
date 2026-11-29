<?php

namespace App\Learning;

final class FixtureProvider implements LearningProvider
{
    public function transcript(string $fingerprint): ?string
    {
        return FixtureCoach::transcript($fingerprint);
    }

    public function coach(string $learnerText, string $transferPrompt, array $observations = [], ?string $framework = null): string
    {
        $feedback = FixtureCoach::coach($learnerText, $transferPrompt);
        $feedback['framework'] = $framework;
        if (! empty($observations['pauseDurations'])) {
            $feedback['evidence_limitations'][] = 'The recording contains quieter intervals. Listen for where a pause helps separate ideas.';
        }

        return json_encode($feedback, JSON_THROW_ON_ERROR);
    }

    public function matchesReference(array $task, string $response): ?bool
    {
        return match (trim($response)) {
            $task['anchor'] => true,
            $task['partial'] => false,
            default => null,
        };
    }
}
