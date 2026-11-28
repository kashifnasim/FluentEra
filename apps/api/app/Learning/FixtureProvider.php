<?php

namespace App\Learning;

final class FixtureProvider implements LearningProvider
{
    public function transcript(string $fingerprint): ?string
    {
        return FixtureCoach::transcript($fingerprint);
    }

    public function coach(string $learnerText, string $transferPrompt): string
    {
        return json_encode(FixtureCoach::coach($learnerText, $transferPrompt), JSON_THROW_ON_ERROR);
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
