<?php

namespace App\Learning;

use UnexpectedValueException;

/** Project a single teaching decision onto the mobile feedback contract. */
final class CoachDecision
{
    public const TYPES = ['grammar_error', 'correct', 'natural_phrasing', 'articulation', 'ambiguous_meaning', 'uncertain_transcript', 'regional_variant'];

    public const INSTRUCTIONS = 'Select one primary decision before composing feedback. If two readings affect the message, choose ambiguous_meaning. If recognition is unresolved, choose uncertain_transcript. Ask one short question naming the possible meanings or words without choosing for the learner. If the learner explicitly identifies their intended word, accept it. Only grammar_error may supply issues. Quote the smallest unique excerpt and replace just that span, preserving surrounding punctuation. Each issue needs a plain reason, a reusable principle and a separate natural example. For correct and regional_variant affirm a specific choice and stop editing. Use natural_phrasing only for a useful optional idiom or shorter wording. Use articulation only to help the listener follow the same facts in a different order. Preserve who did what, tense, conditions, quantity, negation and degrees of certainty. Never add a motive or conclusion. Leave unused optional fields null. A targeted retry names one action on the original idea. The transfer gives a different concrete situation that needs the same choice without supplying its answer. Avoid "use the same pattern". An example may feature Maya and Leo. Keep their invented details out of any learner rewrite. In a clarification case defer practice until the learner answers.';

    /** Narrow decisions where the text itself identifies what must be confirmed or preserved. */
    public static function protectReading(array $feedback, string $source): array
    {
        $name = "(?!She\\b|He\\b|They\\b|We\\b|You\\b|The\\b)[\\p{Lu}][\\p{Ll}'’-]{1,39}";
        if (preg_match("/^($name) (?:told|emailed|messaged) ($name) that (she|he|they) (?:would|will|could|might) [^.!?;]+[.!]?$/u", $source, $m)
            && $m[1] !== $m[2]) {
            $focus = ['strengths' => [], 'evidence_limitations' => ['The person named by the pronoun needs confirmation.'],
                'retry_prompt' => "Who does “$m[3]” refer to here: $m[1], $m[2], or someone else?",
                'transfer_prompt' => 'After clarifying, tell a neighbour who agreed to collect a parcel for whom. Make both people easy to identify.'];
        } elseif (preg_match('/^(?:We|They|I) (?:moved|shifted) (?:the|our) (meeting|appointment|rehearsal|booking|interview|visit) (?:back|forward) (?:by )?(?:one|two|three|four|five|a|an|[1-9][0-9]?) (?:days?|weeks?|hours?)[.!]?$/iu', $source, $m)) {
            $focus = ['strengths' => [], 'evidence_limitations' => ['The original and revised times are unstated.'],
                'retry_prompt' => "What were the original and new times or dates for the $m[1]?",
                'transfer_prompt' => 'Once the change is clear, leave a message for a guest whose bus tour has been rescheduled. Give the old and new times.'];
        } elseif (preg_match('/^The (?:caption|transcript) (?:says|shows|reads) [\\p{L}-]+[.] I meant ([\\p{L}-]{1,40})(?:, [\\p{L} -]{1,50})?[.!]?$/iu', $source, $m)) {
            $focus = ['strengths' => ["You have already identified “$m[1]” as the word you meant."], 'evidence_limitations' => [],
                'retry_prompt' => "Tell the listener what you meant using “$m[1]” and one helpful detail.",
                'transfer_prompt' => 'A voice message has written down the wrong street name. Explain the intended name and give a nearby landmark.'];
        } elseif (preg_match('/\\bonly if\\b[^.!?;]+\\bwould (?:I|we) recommend\\b/iu', $source) && ! $feedback['issues']) {
            $focus = ['strengths' => ['“Only if” limits when you would make your recommendation.'], 'evidence_limitations' => [],
                'retry_prompt' => 'Lead with what you would recommend, then attach the condition with “only if”. Keep the possible outcome separate.',
                'transfer_prompt' => 'Your group might extend a museum visit. Explain when you would recommend the extension, leaving the final decision open.'];
        } else {
            return $feedback;
        }

        return array_replace($feedback, ['issues' => [], 'corrected_text' => null, 'natural_text' => null, 'articulate_text' => null, 'framework' => null], $focus);
    }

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
