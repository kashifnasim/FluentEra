<?php

namespace App\Learning;

final class TeachingEvaluation
{
    public const VERSION = 'teaching-3';

    /** These checks are proxies. A human must judge semantics, clarity and level suitability. */
    public static function findings(array $case, array $feedback): array
    {
        $fail = [];
        try {
            $feedback = FixtureCoach::validate($feedback, $case['text']);
        } catch (\UnexpectedValueException) {
            return ['contract'];
        }
        $correction = $case['expected_correction'];
        if ($correction === null && ($feedback['issues'] || $feedback['corrected_text'] !== null)) {
            $fail[] = 'false_correction';
        }
        if ($correction !== null && (! in_array($feedback['corrected_text'], [$correction, ...($case['accepted_alternatives'] ?? [])], true) || ! $feedback['issues'])) {
            $fail[] = 'expected_edit';
        }
        foreach (['corrected_text', 'natural_text', 'articulate_text'] as $field) {
            if ($case['meaning_anchor'] && $feedback[$field] !== null && ! preg_match('/(?:'.$case['meaning_anchor'].')/iu', $feedback[$field])) {
                $fail[] = 'meaning_anchor';
                break;
            }
        }
        foreach (['corrected_text', 'natural_text', 'articulate_text'] as $field) {
            if ($feedback[$field] === null) {
                continue;
            }
            foreach ($case['preserve'] ?? [] as $pattern) {
                if (! preg_match('/(?:'.$pattern.')/iu', $feedback[$field])) {
                    $fail[] = 'meaning_detail';
                    break 2;
                }
            }
        }
        if (in_array($case['kind'], ['style', 'articulation'], true) && $feedback['natural_text'] === null && $feedback['articulate_text'] === null) {
            $fail[] = 'style_opportunity';
        }
        if ($feedback['natural_text'] !== null && $feedback['natural_text'] === $feedback['articulate_text']) {
            $fail[] = 'indistinct_articulation';
        }
        foreach ($feedback['issues'] as $issue) {
            if (preg_match('/^(?:incorrect|sounds better|wrong (?:word|form)|use the correct (?:word|form))[.!]?$/iu', trim($issue['explanation']))) {
                $fail[] = 'unexplained_edit';
                break;
            }
        }
        if (! $feedback['strengths'] && ! $feedback['issues'] && ! in_array($case['kind'], ['ambiguous', 'asr', 'instruction'], true)) {
            $fail[] = 'no_specific_teaching';
        }
        if ($feedback['retry_prompt'] === $feedback['transfer_prompt'] || in_array($feedback['transfer_prompt'], ['Apply the same pattern in a different setting.', 'Try another situation.'], true)) {
            $fail[] = 'generic_followup';
        }
        if (empty($case['recognition_resolved']) && in_array($case['kind'], ['ambiguous', 'asr'], true) && ! preg_match('/clarif|confirm|mean|intended|transcri|did you|which|could refer/iu', implode(' ', [...$feedback['evidence_limitations'], $feedback['retry_prompt']]))) {
            $fail[] = 'missing_clarification';
        }
        if (AiContract::unsupportedFeedback($feedback, $case['text'])) {
            $fail[] = 'unsupported_claim';
        }

        return $fail;
    }
}
