<?php

namespace App\Learning;

final class FixtureCoach
{
    public static function legacyFixtureTranscript(?string $hash): ?string
    {
        $fixtures = json_decode(file_get_contents(resource_path('curriculum/transcripts.json')), true, flags: JSON_THROW_ON_ERROR);

        return $fixtures[$hash] ?? null;
    }

    public static function unresolvedTranscript(string $text): bool
    {
        return (bool) preg_match('/\b(?:the (?:phone|transcript) (?:may have heard|shows|says|alternates)|I may have said|I said [\p{L}-]+, I think(?=[.!?]?$))\b/iu', $text);
    }

    public static function coach(string $text, string $transfer): array
    {
        $output = ['provider' => 'fixture-1', 'rubric' => 'fixture-coach-4', 'strengths' => [], 'issues' => [], 'corrected_text' => null, 'natural_text' => null, 'articulate_text' => null, 'framework' => null, 'retry_prompt' => 'Try the same idea again in your own words.', 'transfer_prompt' => $transfer, 'evidence_limitations' => ['Fixture feedback covers a small set of reviewed language patterns.']];
        if (preg_match('/^I meant (.{1,80}?), (?:although|but) the transcript says (.{1,80}?)\.$/iu', $text, $word)) {
            $output['strengths'][] = 'You explicitly distinguish “'.$word[1].'” from the transcript’s “'.$word[2].'”.';
            $output['retry_prompt'] = 'Use the word you intended in a fresh sentence. Add a detail that confirms the meaning for the listener.';
            $output['transfer_prompt'] = 'A colleague has written down the wrong item. Restate the intended item and one identifying detail.';

            return $output;
        }
        if (self::unresolvedTranscript($text)) {
            $output['retry_prompt'] = 'Which word did you intend? Confirm it first, then repeat the sentence with a detail that makes the meaning clear.';
            $output['transfer_prompt'] = 'Imagine a colleague misheard an order. Clarify the item by describing what it is used for.';
            $output['evidence_limitations'][] = 'The text mentions a possible transcription difference. The intended word needs confirmation.';

            return $output;
        }
        $rules = [
            ['agreement', '/^(She|He) have (an? [a-z]+(?: [a-z]+){0,2})\.$/i', '$1 has $2.', 'Picture Maya holding a ticket. Say “I have a ticket” for yourself and “she has a ticket” for Maya.'],
            ['past_negative', '/^(I|You|He|She|We|They) (didn[’\']t|did not) went (home|by [a-z]+|to the [a-z]+)\.$/i', '$1 $2 go $3.', 'The helper “did” already carries past time. The action after it takes the base form.'],
            ['since_duration', '/^((?:I have|I[\'’]ve) (?:lived|worked|studied) here) since ((?:two|three|four|five|six|ten|[2-9]|[1-9][0-9]) years)(?=[.!?]?$)/i', '$1 for $2', 'Use “for” with a length of time. Use “since” with a starting point.'],
            ['past_time', '/^Yesterday I go to (work|school)(?=[.!?]?$)/i', 'Yesterday I went to $1', 'Use the past form “went” for this completed action.'],
            ['question_order', '/^Could you tell me where is the (station|library)\?$/i', 'Could you tell me where the $1 is?', '“Could you tell me” already asks the question. Finish it like a statement: “the café is”, as in “Could you tell me where the café is?”'],
            ['say_tell', '/^(I|You|He|She|We|They|Maya|Leo) said (me|you|him|her|us|them|Maya|Leo) (that|(?:the [a-z]+|I|he|she|we|they|you|it) (?:am|are|is|was|were|might|could|will|would|can|had))\b/i', '$1 told $2 $3', 'Maya said the bus was late. Maya told Leo the bus was late. When Leo is the listener, “said Leo” misses “to”. Put Leo straight after “told”, or use “said to Leo”.'],
            ['possible_past', '/^((?:Had [\p{L} -]+, )?(?:it|she|he|they|we|I|the [\p{L}-]+) (?:might|could|may)) has (changed|helped|differed|worked|arrived|failed|been|gone)\b/iu', '$1 have $2', 'Imagine Leo missed the bus. “He might have walked” leaves the trip uncertain. Keep the word that signals a possibility and use “have” to look back.'],
            ['verb_pattern', '/^I look forward to meet you\.$/i', 'I look forward to meeting you.', 'After “look forward to”, use the -ing form for an activity.'],
            ['decision_collocation', '/^Yesterday I did a decision about (the delivery|the schedule)(?=[.!?]?$)/i', 'Yesterday I made a decision about $1', 'The usual verb with “a decision” here is “make”. Its past form is “made”.'],
            ['article_sound', '/^I have a (appointment|umbrella|envelope|invitation)\b/i', 'I have an $1', 'Use “an” before this noun because it starts with a vowel sound.'],
        ];
        foreach ($rules as [$category,$pattern,$replacement,$explanation]) {
            if (preg_match($pattern, $text, $m) && substr_count($text, $m[0]) === 1) {
                $correction = preg_replace($pattern, $replacement, $m[0]);
                $output['issues'][] = ['excerpt' => $m[0], 'category' => $category, 'correction' => $correction, 'explanation' => $explanation];
                $output['corrected_text'] = str_replace($m[0], $correction, $text);
                $output['retry_prompt'] = match ($category) {
                    'agreement' => 'Keep the person and object. Retell it with the present verb that fits one person.',
                    'past_negative' => 'Keep the trip negative. Use the helper for past time and rebuild the action after it.',
                    'since_duration' => 'Keep the activity and the same length of time. Connect them with the duration phrase.',
                    'past_time' => 'Keep your time expression. Retell the completed action with its past form.',
                    'decision_collocation' => 'Keep the decision and its timing. Rebuild the phrase with the verb that goes with “decision”.',
                    'article_sound' => 'Keep the noun and its details. Say the first sound of the noun, then choose the article that fits.',
                    'question_order' => 'Keep “Could you tell me”. Name the place before saying where it is.',
                    'verb_pattern' => 'Keep the activity. Rebuild the phrase after “look forward to” with an -ing form.',
                    'say_tell' => 'Pass on your original message again. Keep who spoke, who heard it and exactly what they heard.',
                    'possible_past' => 'Look back at the same possible outcome. Keep the uncertainty and rebuild the words after it.',
                };
                $output['transfer_prompt'] = match ($category) {
                    'agreement' => 'Describe something a different friend owns and say what they use it for.',
                    'past_negative' => 'A friend expected you at a shop yesterday. Explain one place you did not go.',
                    'since_duration' => 'Tell a colleague how long you have practised a hobby.',
                    'past_time' => 'Describe a trip you took last week in one complete sentence.',
                    'decision_collocation' => 'Tell a teammate about a different decision you made this week.',
                    'article_sound' => 'Tell a neighbour about one object you need for a picnic.',
                    'question_order' => 'Politely ask a visitor where the library is.',
                    'verb_pattern' => 'Tell a teammate about an activity you look forward to.',
                    'say_tell' => 'At the library, Leo hears that the doors will close early. Pass the news to Maya and make clear who heard it.',
                    'possible_past' => 'A parcel is missing after a move. Give Maya one possible explanation without claiming you know what happened.',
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
        if (preg_match('/^I want to ask you a question about (the [a-z]+)\.$/i', $text, $parts)) {
            $output['strengths'][] = 'You name the topic before asking the question.';
            $output['natural_text'] = 'I’d like to ask you about '.$parts[1].'.';
            $output['retry_prompt'] = 'Introduce the same topic in fewer words. Keep the invitation to talk.';
            $output['transfer_prompt'] = 'At a help desk, introduce a question about a timetable in one short opening.';
        }
        if (! $output['issues'] && ! $output['strengths'] && ! AiContract::containsUnsupportedClaim([$text])) {
            // Restrict conditional rearrangements to concrete states. Moving “if you ask me” changes its function.
            if (preg_match('/^(Although|Even though|If(?= (?:the|our|this|that|your) [\p{L} -]+ (?:is|are|remains?|opens?|closes?|arrives?)\b| it (?:rains|snows)\b)) ([^,;.!?:“”"]+), ([^,;.!?:“”"]+)\.$/iu', $text, $clause)) {
                $conditional = strtolower($clause[1]) === 'if';
                $output['strengths'][] = $conditional
                    ? '“'.$clause[1].'” tells the listener when the main idea applies.'
                    : '“'.$clause[1].'” signals a qualification before the main point.';
                $output['articulate_text'] = ucfirst($clause[3]).($conditional ? ' ' : ', ').strtolower($clause[1]).' '.$clause[2].'.';
                $output['retry_prompt'] = $conditional
                    ? 'Lead with the result this time. Keep the same condition so the result does not sound certain.'
                    : 'Lead with your main point this time. Keep the qualification and decide which version fits your listener.';
                $output['transfer_prompt'] = $conditional
                    ? 'Suggest a backup meeting place to a visitor and say exactly when to use it.'
                    : 'Recommend a small trial to a colleague while acknowledging one limit on what it could show.';
            } elseif (preg_match('/^(?:It is my view that|I am of the opinion that) ([^;.!?:"“”]+)\.$/iu', $text, $stance)) {
                $output['strengths'][] = 'The opening makes clear that you are giving your own view.';
                $output['natural_text'] = 'In my view, '.$stance[1].'.';
                $output['retry_prompt'] = 'Shorten the opening that introduces your view. Keep the same degree of certainty in the claim itself.';
                $output['transfer_prompt'] = 'Give a project partner a tentative opinion about a deadline in one concise sentence.';
            }
        }
        if (! $output['issues'] && ! $output['strengths'] && ! AiContract::containsUnsupportedClaim([$text])) {
            $output = array_replace($output, ConversationCue::forResponse($text));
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
        $edits = [];
        foreach ($output['issues'] as $issue) {
            if (! is_array($issue) || array_diff(array_keys($issue), ['excerpt', 'category', 'correction', 'explanation']) || count($issue) !== 4) {
                throw new \UnexpectedValueException('Invalid issue fields.');
            }
            if (! is_string($issue['excerpt']) || $issue['excerpt'] === '' || ! str_contains($source, $issue['excerpt']) || ! is_string($issue['correction'])) {
                throw new \UnexpectedValueException('Ungrounded issue.');
            }
            $strings = array_merge($strings, array_values($issue));
            $edits[$issue['excerpt']] = $issue['correction'];
        }
        foreach ($strings as $value) {
            if (! is_string($value) || trim($value) === '' || mb_strlen($value) > 3200) {
                throw new \UnexpectedValueException('Invalid feedback text.');
            }
        }
        if ($output['corrected_text'] !== null && $output['corrected_text'] !== strtr($source, $edits)) {
            throw new \UnexpectedValueException('Correction changes unrelated text.');
        }

        return $output;
    }
}
