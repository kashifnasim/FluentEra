<?php

namespace App\Learning;

final class FixtureCoach
{
    public static function transcript(?string $hash): ?string
    {
        $fixtures = json_decode(file_get_contents(resource_path('curriculum/transcripts.json')), true, flags: JSON_THROW_ON_ERROR);

        return $fixtures[$hash] ?? null;
    }

    public static function coach(string $text, string $transfer): array
    {
        $output = ['provider' => 'fixture-1', 'rubric' => 'coach-1', 'strengths' => [], 'issues' => [], 'corrected_text' => null, 'natural_text' => null, 'articulate_text' => null, 'framework' => null, 'retry_prompt' => 'Try the same idea again in your own words.', 'transfer_prompt' => $transfer, 'evidence_limitations' => ['Fixture feedback covers a small set of reviewed language patterns.']];
        $rules = [
            ['since_duration', '/\b(I have (?:lived|worked|studied) here) since ((?:two|three|four|five|six|ten) years)\b/i', '$1 for $2', 'Use “for” with a length of time. Use “since” with a starting point.'],
            ['past_time', '/\bYesterday I go to (work|school)\b/i', 'Yesterday I went to $1', 'Use the past form “went” for this completed action.'],
            ['article_sound', '/\bI have a appointment\b/i', 'I have an appointment', 'Use “an” before the opening vowel sound in “appointment”.'],
        ];
        foreach ($rules as [$category,$pattern,$replacement,$explanation]) {
            if (preg_match($pattern, $text, $m)) {
                $correction = preg_replace($pattern, $replacement, $m[0]);
                $output['issues'][] = ['excerpt' => $m[0], 'category' => $category, 'correction' => $correction, 'explanation' => $explanation];
                $output['corrected_text'] = str_replace($m[0], $correction, $text);
                $output['retry_prompt'] = 'Say or write your idea again using the corrected pattern.';
                break;
            }
        }
        if (in_array($text, ['I have lived here since three years.', 'I have lived here for three years.'], true)) {
            $output['strengths'][] = 'You identified the activity and its duration.';
            $output['natural_text'] = "I've lived here for three years.";
            $output['articulate_text'] = 'For the past three years, I have lived here.';
        }
        if (! $output['issues'] && ! $output['strengths']) {
            $output['evidence_limitations'][] = 'No reviewed correction applies to this sample.';
        }

        return self::validate($output, $text);
    }

    public static function validate(array $output, string $source): array
    {
        foreach (['strengths', 'issues', 'evidence_limitations'] as $key) {
            if (! is_array($output[$key] ?? null)) {
                throw new \UnexpectedValueException('Invalid coach structure.');
            }
        }
        if (count($output['issues']) > 3) {
            throw new \UnexpectedValueException('Too many issues.');
        }
        foreach ($output['issues'] as $issue) {
            if (empty($issue['excerpt']) || ! str_contains($source, $issue['excerpt']) || empty($issue['correction']) || empty($issue['explanation'])) {
                throw new \UnexpectedValueException('Ungrounded issue.');
            }
        }

        return $output;
    }
}
