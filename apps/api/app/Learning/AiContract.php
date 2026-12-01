<?php

namespace App\Learning;

use UnexpectedValueException;

final class AiContract
{
    private static function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false];
    }

    public static function schema(string $purpose, string $coachVersion = OpenAiProvider::COACH_VERSION): array
    {
        $text = ['type' => 'string'];
        $optional = ['type' => ['string', 'null']];
        $strings = ['type' => 'array', 'items' => $text];
        $item = self::object(['passage' => $text, 'question' => $text, 'options' => $strings, 'answer' => $text]);
        $pair = self::object(['initial' => $item, 'transfer' => $item]);
        $prompt = self::object(['prompt' => $text, 'transfer' => $text]);

        $patterns = ['since_duration', 'past_time', 'article_sound', 'decision_collocation', 'verb_pattern', 'question_order', 'agreement', 'preposition', 'word_choice', 'word_order', 'other'];
        if ($coachVersion === 'coach-4') {
            array_push($patterns, 'say_tell', 'possible_past');
        }

        $issue = ['excerpt' => $text, 'category' => ['type' => 'string', 'enum' => $patterns], 'correction' => $text, 'explanation' => $text];
        $decision = [];
        if ($coachVersion === 'coach-4') {
            $decision = ['decision' => ['type' => 'string', 'enum' => CoachDecision::TYPES], 'clarification' => $optional];
            $issue += ['principle' => $text, 'example' => $text];
        }

        return match ($purpose) {
            'coach' => self::object($decision + ['strengths' => $strings, 'issues' => ['type' => 'array', 'items' => self::object($issue)], 'natural_text' => $optional,
                'articulate_text' => $optional, 'framework' => $optional, 'retry_prompt' => $text, 'transfer_prompt' => $text, 'evidence_limitations' => $strings]),
            'assess' => self::object(['decision' => ['type' => 'string', 'enum' => ['supported', 'omission', 'unknown']], 'excerpt' => $optional, 'observation' => $text]),
            'lessons' => self::object(['speaking' => $prompt, 'writing' => $prompt, 'reading' => $pair, 'listening' => $pair]),
        };
    }

    public static function check(mixed $value, array $schema): void
    {
        $type = $schema['type'];
        if (is_array($type) && $value === null) {
            return;
        }
        if ($type === 'object') {
            if (! is_array($value) || count($value) !== count($schema['properties']) || array_diff_key($schema['properties'], $value)) {
                throw new UnexpectedValueException('Invalid structured fields.');
            }
            foreach ($schema['properties'] as $key => $spec) {
                self::check($value[$key], $spec);
            }
        } elseif ($type === 'array') {
            if (! is_array($value) || ! array_is_list($value) || count($value) > 3) {
                throw new UnexpectedValueException('Invalid teaching list.');
            }
            foreach ($value as $entry) {
                self::check($entry, $schema['items']);
            }
        } elseif (! is_string($value) || trim($value) === '' || mb_strlen($value) > 3200 || (isset($schema['enum']) && ! in_array($value, $schema['enum'], true))) {
            throw new UnexpectedValueException('Invalid teaching text.');
        }
    }

    public static function feedback(array $out, string $source, string $model, string $version = OpenAiProvider::COACH_VERSION): array
    {
        if ($version === 'coach-4') {
            $out = CoachDecision::project($out);
            foreach (['natural_text', 'articulate_text'] as $field) {
                if ($out[$field] !== null && trim($out[$field]) === trim($source)) {
                    $out[$field] = null;
                    $out['framework'] = null;
                }
            }
        }
        $edits = [];
        $spans = [];
        foreach ($out['issues'] as $index => $issue) {
            $excerpt = $issue['excerpt'];
            if (substr_count($source, $excerpt) !== 1 || isset($edits[$excerpt]) || $issue['correction'] === $excerpt) {
                throw new UnexpectedValueException('Ambiguous correction.');
            }
            $start = strpos($source, $excerpt);
            $end = $start + strlen($excerpt);
            foreach ($spans as [$left, $right]) {
                if ($start < $right && $left < $end) {
                    throw new UnexpectedValueException('Overlapping corrections.');
                }
            }
            if ($version === 'coach-4' && isset($source[$end]) && str_contains('.?!,;:', $source[$end])
                && str_ends_with($issue['correction'], $source[$end]) && ! str_ends_with($excerpt, $source[$end])) {
                $out['issues'][$index]['correction'] = $issue['correction'] = substr($issue['correction'], 0, -1);
            }
            $spans[] = [$start, $end];
            $edits[$excerpt] = $issue['correction'];
        }
        if (! $out['strengths'] && ! $out['evidence_limitations']) {
            throw new UnexpectedValueException('Missing teaching evidence.');
        }
        if (self::unsupportedFeedback($out, $source)) {
            throw new UnexpectedValueException('Unsupported grade or audio judgment.');
        }

        $feedback = FixtureCoach::validate($out + ['provider' => $model, 'rubric' => $version, 'corrected_text' => $edits ? strtr($source, $edits) : null], $source);

        return $version === 'coach-4' ? CoachDecision::protectReading($feedback, $source) : $feedback;
    }

    public static function unsupportedFeedback(array $out, string $source): bool
    {
        $advice = [...$out['strengths'], ...$out['evidence_limitations'], ...array_column($out['issues'], 'explanation'),
            $out['retry_prompt'], $out['transfer_prompt'], $out['framework'] ?? ''];
        $rewrites = [...array_column($out['issues'], 'correction'), $out['natural_text'], $out['articulate_text']];
        // “3/10 forms” can be a learner's factual quantity. Keep the numerator so an explicit grade is still detected.
        preg_match_all('~\b(\d+)\s*/\s*(10|100)\s+(\p{L}+)~u', $source, $quantities, PREG_SET_ORDER);
        $facts = [];
        foreach ($quantities as [$phrase, $part, $total, $noun]) {
            $facts[$phrase] = "$part of $total $noun";
        }
        foreach ($rewrites as $rewrite) {
            if ($rewrite !== null && $rewrite !== $source) {
                $advice[] = strtr($rewrite, $facts);
            }
        }

        return self::containsUnsupportedClaim($advice);
    }

    public static function containsUnsupportedClaim(array $advice): bool
    {
        foreach ($advice as $line) {
            if (preg_match('~\b(?:you (?:are|were|have reached|have achieved|have progressed to)|you[’\'](?:re|ve reached)|your (?:CEFR |English |proficiency )?level (?:is|was)) (?:now |at |already |at level |level |CEFR )*(?:A[12]|B[12]|C[12])\b|\byour (?:English|proficiency|fluency|pronunciation|accent|grammar) (?:has (?:clearly |really )?improved|is (?:getting |much )?better)\b~iu', $line)) {
                return true;
            }
            if (preg_match('~\b(?:score|grade|pronunciation|accent)\s*(?:is|was|of|:)?\s*\d|\b\d+\s*/\s*(?:10|100)\b|\byour (?:pronunciation|accent|intonation) (?:is|was|sounds|needs)\b|\byou (?:mispronounced|scored)\b|\byou (?:have|had) (?:a |an )?(?:strong|heavy|thick) accent\b~iu', $line)) {
                return true;
            }
        }

        return false;
    }

    public static function assessment(array $out, string $source): array
    {
        if (self::containsUnsupportedClaim([$out['observation']])) {
            throw new UnexpectedValueException('Unsupported assessment claim.');
        }
        $met = match ($out['decision']) {
            'supported' => true, 'omission' => false, 'unknown' => null
        };
        if (($out['excerpt'] !== null && ! str_contains($source, $out['excerpt'])) || ($met !== null && $out['excerpt'] === null)) {
            throw new UnexpectedValueException('Ungrounded assessment evidence.');
        }

        return ['met' => $met, 'excerpt' => $out['excerpt'] ?? '', 'observation' => $out['observation']];
    }

    public static function activityOpening(string $text): string
    {
        return mb_substr(mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text))), 0, 160);
    }

    public static function lessons(array $out, array $recent): array
    {
        foreach (['reading', 'listening'] as $skill) {
            foreach ($out[$skill] as $item) {
                if (count(array_unique($item['options'])) !== 3 || ! in_array($item['answer'], $item['options'], true)) {
                    throw new UnexpectedValueException('Invalid comprehension key.');
                }
            }
        }

        $seen = [];
        foreach ($out as $skill => $activity) {
            $text = isset($activity['prompt']) ? [$activity['prompt'], $activity['transfer']] : [$activity['initial']['passage'], $activity['transfer']['passage']];
            $openings = array_map(self::activityOpening(...), $text);
            if ($openings[0] === $openings[1] || array_intersect($openings, $seen) || array_intersect($openings, $recent[$skill] ?? [])) {
                throw new UnexpectedValueException('Use different activities for each skill and transfer.');
            }
            array_push($seen, ...$openings);
        }

        return $out;
    }
}
