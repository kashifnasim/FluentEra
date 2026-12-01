<?php

namespace App\Learning;

use UnexpectedValueException;

/** Project a single teaching decision onto the mobile feedback contract. */
final class CoachDecision
{
    public const TYPES = ['grammar_error', 'correct', 'natural_phrasing', 'articulation', 'ambiguous_meaning', 'uncertain_transcript', 'regional_variant'];

    public const INSTRUCTIONS = 'Select one primary decision before composing feedback. If two readings affect the message, choose ambiguous_meaning. If recognition is unresolved, choose uncertain_transcript. Ask one short question naming the possible meanings or words without choosing for the learner. If the learner explicitly identifies their intended word, accept it. Only grammar_error may supply issues. Quote the smallest unique excerpt and replace just that span, preserving surrounding punctuation. Each issue needs a plain reason, a reusable principle and a separate natural example. For correct and regional_variant affirm a specific choice and stop editing. Use natural_phrasing only for a useful optional idiom or shorter wording. Use articulation only to help the listener follow the same facts in a different order. Preserve who did what, tense, conditions, quantity, negation and degrees of certainty. Never add a motive or conclusion. Leave unused optional fields null. A targeted retry names one action on the original idea. The transfer gives a different concrete situation that needs the same choice without supplying its answer. Avoid "use the same pattern". An example may feature Maya and Leo. Keep their invented details out of any learner rewrite. In a clarification case defer practice until the learner answers.';

    public static function project(array $out): array
    {
        $decision = $out['decision'];
        $question = $out['clarification'];
        unset($out['decision'], $out['clarification']);
        $clarify = in_array($decision, ['ambiguous_meaning', 'uncertain_transcript'], true);
        if ($clarify) {
            if ($question === null || ! str_ends_with(trim($question), '?')) {
                throw new UnexpectedValueException('Clarification requires a question.');
            }
            $out['retry_prompt'] = $question;
            $out['strengths'] = [];
            $out['evidence_limitations'] = [$decision === 'uncertain_transcript'
                ? 'Confirm the intended wording before practising it.'
                : 'Confirm the intended meaning before practising it.'];
        }

        if ($decision === 'grammar_error') {
            if (! $out['issues']) {
                throw new UnexpectedValueException('Missing evidence for the correction.');
            }
            foreach ($out['issues'] as &$issue) {
                $issue['explanation'] = implode(' ', array_unique([$issue['explanation'], $issue['principle'], 'For example: '.$issue['example']]));
                unset($issue['principle'], $issue['example']);
            }
            unset($issue);
        } else {
            $out['issues'] = [];
        }

        if ($decision !== 'natural_phrasing') {
            $out['natural_text'] = null;
        }
        if ($decision !== 'articulation') {
            $out['articulate_text'] = null;
            $out['framework'] = null;
        }

        return $out;
    }
}
