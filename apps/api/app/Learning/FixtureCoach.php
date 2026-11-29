<?php

namespace App\Learning;

final class FixtureCoach
{
    public static function legacyFixtureTranscript(?string $hash): ?string
    {
        $fixtures = json_decode(file_get_contents(resource_path('curriculum/transcripts.json')), true, flags: JSON_THROW_ON_ERROR);

        return $fixtures[$hash] ?? null;
    }

    public static function coach(string $text, string $transfer): array
    {
        $output = ['provider' => 'fixture-1', 'rubric' => 'coach-1', 'strengths' => [], 'issues' => [], 'corrected_text' => null, 'natural_text' => null, 'articulate_text' => null, 'framework' => null, 'retry_prompt' => 'Try the same idea again in your own words.', 'transfer_prompt' => $transfer, 'evidence_limitations' => ['Fixture feedback covers a small set of reviewed language patterns.']];
        $rules = [
            ['since_duration', '/^((?:I have|I[\'’]ve) (?:lived|worked|studied) here) since ((?:two|three|four|five|six|ten|[2-9]|[1-9][0-9]) years)(?=[.!?]?$)/i', '$1 for $2', 'Use “for” with a length of time. Use “since” with a starting point.'],
            ['past_time', '/^Yesterday I go to (work|school)(?=[.!?]?$)/i', 'Yesterday I went to $1', 'Use the past form “went” for this completed action.'],
            ['question_order', '/^Could you tell me where is the (station|library)\?$/i', 'Could you tell me where the $1 is?', 'In an embedded question, the subject comes before the verb.'],
            ['verb_pattern', '/^I look forward to meet you\.$/i', 'I look forward to meeting you.', 'After “look forward to”, use the -ing form for an activity.'],
            ['decision_collocation', '/^Yesterday I did a decision about (the delivery|the schedule)(?=[.!?]?$)/i', 'Yesterday I made a decision about $1', 'The usual verb with “a decision” here is “make”. Its past form is “made”.'],
            ['article_sound', '/^I have a appointment(?=[.!?]?$)/i', 'I have an appointment', 'Use “an” before the opening vowel sound in “appointment”.'],
        ];
        foreach ($rules as [$category,$pattern,$replacement,$explanation]) {
            if (preg_match($pattern, $text, $m)) {
                $correction = preg_replace($pattern, $replacement, $m[0]);
                $output['issues'][] = ['excerpt' => $m[0], 'category' => $category, 'correction' => $correction, 'explanation' => $explanation];
                $output['corrected_text'] = str_replace($m[0], $correction, $text);
                $output['retry_prompt'] = 'Say or write your idea again using the corrected pattern.';
                $output['transfer_prompt'] = match ($category) {
                    'since_duration' => 'Tell a colleague how long you have practised a hobby.',
                    'past_time' => 'Describe a trip you took last week in one complete sentence.',
                    'decision_collocation' => 'Tell a teammate about a different decision you made this week.',
                    'article_sound' => 'Tell a neighbour about one object you need for a picnic.',
                    'question_order' => 'Politely ask a visitor where the library is.',
                    'verb_pattern' => 'Tell a teammate about an activity you look forward to.',
                };
                break;
            }
        }
        if (in_array($text, ['I have lived here since three years.', 'I have lived here for three years.'], true)) {
            $output['strengths'][] = 'You identified the activity and its duration.';
            $output['natural_text'] = "I've lived here for three years.";
            $output['articulate_text'] = 'For the past three years, I have lived here.';
        }
        if ($text === 'I agree with this plan because it saves time.') {
            $output['strengths'][] = 'You gave your position and a reason.';
            $output['natural_text'] = 'I agree with the plan because it saves time.';
            $output['articulate_text'] = 'The time savings are why I agree with this plan.';
        }
        if (! $output['issues'] && ! $output['strengths']) {
            $output['evidence_limitations'][] = 'No reviewed correction applies to this sample.';
        }

        return $output;
    }

    public static function validate(array $output, string $source): array
    {
        $fields = ['provider', 'rubric', 'strengths', 'issues', 'corrected_text', 'natural_text', 'articulate_text', 'framework', 'retry_prompt', 'transfer_prompt', 'evidence_limitations'];
        if (array_diff(array_keys($output), $fields) || array_diff($fields, array_keys($output))) {
            throw new \UnexpectedValueException('Invalid feedback fields.');
        }
        foreach (['strengths', 'issues', 'evidence_limitations'] as $key) {
            if (! is_array($output[$key]) || ! array_is_list($output[$key]) || count($output[$key]) > 3) {
                throw new \UnexpectedValueException('Invalid feedback list.');
            }
        }
        $strings = array_merge($output['strengths'], $output['evidence_limitations'], [$output['provider'], $output['rubric'], $output['retry_prompt'], $output['transfer_prompt']]);
        foreach (['corrected_text', 'natural_text', 'articulate_text', 'framework'] as $field) {
            if ($output[$field] !== null) {
                $strings[] = $output[$field];
            }
        }
        $corrected = $source;
        foreach ($output['issues'] as $issue) {
            if (! is_array($issue) || array_diff(array_keys($issue), ['excerpt', 'category', 'correction', 'explanation']) || count($issue) !== 4) {
                throw new \UnexpectedValueException('Invalid issue fields.');
            }
            if (! is_string($issue['excerpt']) || $issue['excerpt'] === '' || ! str_contains($source, $issue['excerpt']) || ! is_string($issue['correction'])) {
                throw new \UnexpectedValueException('Ungrounded issue.');
            }
            $strings = array_merge($strings, array_values($issue));
            $corrected = str_replace($issue['excerpt'], $issue['correction'], $corrected);
        }
        foreach ($strings as $value) {
            if (! is_string($value) || trim($value) === '' || mb_strlen($value) > 3200) {
                throw new \UnexpectedValueException('Invalid feedback text.');
            }
        }
        if ($output['corrected_text'] !== null && $output['corrected_text'] !== $corrected) {
            throw new \UnexpectedValueException('Correction changes unrelated text.');
        }

        return $output;
    }
}
