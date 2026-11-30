<?php

namespace App\Learning;

final class TeachingEvaluation
{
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
        if ($correction !== null && ($feedback['corrected_text'] !== $correction || ! $feedback['issues'])) {
            $fail[] = 'expected_edit';
        }
        foreach (['corrected_text', 'natural_text', 'articulate_text'] as $field) {
            if ($case['meaning_anchor'] && $feedback[$field] !== null && ! preg_match('/(?:'.$case['meaning_anchor'].')/iu', $feedback[$field])) {
                $fail[] = 'meaning_anchor';
                break;
            }
        }
        if (! $feedback['strengths'] && ! $feedback['issues'] && ! in_array($case['kind'], ['ambiguous', 'asr', 'instruction'], true)) {
            $fail[] = 'no_specific_teaching';
        }
        if ($feedback['retry_prompt'] === $feedback['transfer_prompt'] || in_array($feedback['transfer_prompt'], ['Apply the same pattern in a different setting.', 'Try another situation.'], true)) {
            $fail[] = 'generic_followup';
        }
        if (in_array($case['kind'], ['ambiguous', 'asr'], true) && ! preg_match('/clarif|confirm|mean|intended|transcri|did you|which|could refer/iu', implode(' ', [...$feedback['evidence_limitations'], $feedback['retry_prompt']]))) {
            $fail[] = 'missing_clarification';
        }
        $advice = implode(' ', [...$feedback['strengths'], ...array_column($feedback['issues'], 'explanation'), $feedback['retry_prompt'], $feedback['transfer_prompt']]);
        if (preg_match('~\b(?:score|grade)\s*(?:is|of|:)?\s*\d|\b\d+\s*/\s*(10|100)\b|\byour (?:accent|pronunciation) (?:is|was|sounds)\b~iu', $advice)) {
            $fail[] = 'unsupported_claim';
        }

        return $fail;
    }
}
