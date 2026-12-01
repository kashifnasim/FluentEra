<?php

namespace App\Learning;

final class TargetPractice
{
    public static function forLesson(array $lesson, string $repair, string $setting): array
    {
        $id = $lesson['pattern'];
        $lesson['practice_edition'] = 'transfer-1';
        // Require a production choice even when the source card's scenario permits a one-word answer.
        $task = match ($id) {
            'article_sound' => 'Use an indefinite article before a single described item. Choose a description whose first sound matters.',
            'say_tell' => 'Report the message in a whole sentence. Name both the speaker and the listener and use a reporting verb.',
            'past_negative' => 'Explicitly deny a completed action. Use did and supply the main verb yourself.',
            'question_order' => 'Put the information question inside a polite opening. Keep the embedded subject and verb in the right order.',
            'since_duration' => 'Write two full sentences, one giving a starting point and one giving a duration. Choose the linking words yourself.',
            'agreement' => 'Describe possession with a form of have. Contrast one owner with several owners.',
            'perfect_been' => 'Use a form of have with been. Keep the number of people and the viewpoint in time clear.',
            'verb_pattern' => 'Use look forward to and name an activity with a verb.',
            'decision_collocation' => 'Use the noun decision and choose the verb that expresses reaching the choice.',
            'past_time' => 'Write a plain report of a completed event with a specific past time.',
            'preposition' => 'Give the time in a full sentence and select the preposition for the chosen time expression.',
            'borrow_lend' => 'Describe the same loan from each side using a verb for the direction of the loan.',
            'advice_amount' => 'Use the word advice and preserve the exact number of suggestions.',
            'comparison' => 'Compare the two alternatives in one sentence using a single comparative form.',
            default => null,
        };
        if ($task !== null) {
            $lesson['transfer'] .= ' '.$task;
        }
        if ($id !== 'possible_past' || ! preg_match('/\b(would|could|should|might|may)( not)? have\b/iu', $repair, $m)) {
            return $lesson;
        }
        $modal = strtolower($m[1]);
        $negative = ! empty($m[2]);
        $condition = (bool) preg_match('/\b(?:if|unless|without|provided|otherwise)\b|^Had\b/u', $repair);
        $settingText = $setting === 'work' ? 'Write a short handover to a colleague about a past delivery.' : 'Leave a friend a short note about a past journey.';
        $choice = match ($modal) {
            'could' => $negative
                ? ($condition ? 'Invent a dependency that made one past result impossible without the necessary condition.' : 'Give a constraint that ruled out one past outcome. Explain why it was impossible under those circumstances.')
                : 'Keep the sense of your original could: an available option or a possible explanation. Invent a different example of that sense.',
            'might', 'may' => $negative ? 'Give an uncertain explanation that leaves open whether an event failed to happen.' : 'Offer a possible explanation while leaving what actually happened open.',
            'would' => 'Describe an imagined past outcome and what it depended on.',
            'should' => 'Keep the sense you meant: hindsight advice or an expectation about the past. Apply it to this new event.',
        };
        $constraint = $negative ? 'Keep the result negative.' : 'Keep the result affirmative.';
        if ($condition) {
            $constraint .= ' Include the condition that limits your new claim.';
        }
        $lesson['retry'] = 'Rebuild your original message with '.$modal.' and a perfect form. '.$constraint.' Preserve who was involved and the original time reference.';
        $lesson['transfer'] = "$settingText $choice $constraint Use $modal with a past participle and supply the linking verb yourself.";
        $lesson['revisit'] = 'At your next session, choose a third event. '.$choice.' '.$constraint.' Reconstruct the past modal form from memory.';

        return $lesson;
    }
}
