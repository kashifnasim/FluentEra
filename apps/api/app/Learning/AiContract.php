<?php

namespace App\Learning;

use UnexpectedValueException;

final class AiContract
{
    private static function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false];
    }

    public static function schema(string $purpose): array
    {
        $text = ['type' => 'string'];
        $optional = ['type' => ['string', 'null']];
        $strings = ['type' => 'array', 'items' => $text];
        $item = self::object(['passage' => $text, 'question' => $text, 'options' => $strings, 'answer' => $text]);
        $pair = self::object(['initial' => $item, 'transfer' => $item]);
        $prompt = self::object(['prompt' => $text, 'transfer' => $text]);

        return match ($purpose) {
            'coach' => self::object(['strengths' => $strings, 'issues' => ['type' => 'array', 'items' => self::object([
                'excerpt' => $text, 'category' => ['type' => 'string', 'enum' => ['since_duration', 'past_time', 'article_sound', 'decision_collocation', 'verb_pattern', 'question_order', 'agreement', 'preposition', 'word_choice', 'word_order', 'other']],
                'correction' => $text, 'explanation' => $text])], 'natural_text' => $optional,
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

    public static function feedback(array $out, string $source, string $model): array
    {
        $edits = [];
        foreach ($out['issues'] as $issue) {
            $excerpt = $issue['excerpt'];
            if (substr_count($source, $excerpt) !== 1 || isset($edits[$excerpt]) || $issue['correction'] === $excerpt) {
                throw new UnexpectedValueException('Ambiguous correction.');
            }
            $edits[$excerpt] = $issue['correction'];
        }
        if (! $out['strengths'] && ! $out['evidence_limitations']) {
            throw new UnexpectedValueException('Missing teaching evidence.');
        }
        $advice = [...$out['strengths'], ...array_column($out['issues'], 'explanation'), $out['retry_prompt'], $out['transfer_prompt'], $out['framework'] ?? ''];
        foreach ($advice as $line) {
            if (preg_match('~\\b(?:score|grade|pronunciation|accent)\\s*(?:is|was|of|:)?\\s*\\d|\\b\\d+\\s*/\\s*(?:10|100)\\b|\\byour (?:pronunciation|accent) (?:is|was|sounds)\\b~iu', $line)) {
                throw new UnexpectedValueException('Unsupported grade or audio judgment.');
            }
        }

        return FixtureCoach::validate($out + ['provider' => $model, 'rubric' => 'coach-2', 'corrected_text' => $edits ? strtr($source, $edits) : null], $source);
    }

    public static function assessment(array $out, string $source): array
    {
        $met = match ($out['decision']) {
            'supported' => true, 'omission' => false, 'unknown' => null
        };
        if (($out['excerpt'] !== null && ! str_contains($source, $out['excerpt'])) || ($met !== null && $out['excerpt'] === null)) {
            throw new UnexpectedValueException('Ungrounded assessment evidence.');
        }

        return ['met' => $met, 'excerpt' => $out['excerpt'] ?? '', 'observation' => $out['observation']];
    }

    public static function lessons(array $out): array
    {
        foreach (['reading', 'listening'] as $skill) {
            foreach ($out[$skill] as $item) {
                if (count(array_unique($item['options'])) !== 3 || ! in_array($item['answer'], $item['options'], true)) {
                    throw new UnexpectedValueException('Invalid comprehension key.');
                }
            }
            if ($out[$skill]['initial']['passage'] === $out[$skill]['transfer']['passage']) {
                throw new UnexpectedValueException('Transfer requires a fresh passage.');
            }
        }

        return $out;
    }
}
