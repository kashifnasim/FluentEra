<?php

namespace App\Learning;

/** Optional teaching moves for language we can identify in the learner's own response. */
final class ConversationCue
{
    public static function forResponse(string $text): array
    {
        if (preg_match('/["“”]/u', $text)) {
            return []; // Quoted material can be somebody else's words or a deliberate example.
        }
        $listener = '(?:me|you|him|her|us|them|Maya|Leo)';
        $message = '(?:that\b|(?:the [a-z]+|I|he|she|we|they|you|it) (?:am|are|is|was|were|might|could|will|would|can|had)\b)';
        if (preg_match("/^(?:I|you|he|she|we|they|Maya|Leo) (?:told $listener|said(?: to $listener)?) (?=$message)/i", $text, $opening)) {
            return [
                'strengths' => ['“'.trim($opening[0]).'” introduces the message. “Told” can name the person who heard it. “Said” can introduce the words directly.'],
                'retry_prompt' => 'Pass on the same news again. Keep the speaker, the message and any listener you named.',
                'transfer_prompt' => 'A neighbour gives Leo news about the lift. Pass it on to Maya and make clear who heard the news.',
            ];
        }
        if (preg_match('/^I (?:saw|watched|spotted) (?:the|a) [\p{L} -]+ with (?:the|a|my|some) (?:telescope|camera|binoculars)\.$/iu', $text)) {
            return [
                'retry_prompt' => 'Who had the equipment, you or the person you saw? Put that detail beside the person you mean.',
                'transfer_prompt' => 'Maya saw a cyclist on a walk. Add a camera to the scene and make it clear who had it.',
            ];
        }
        if (preg_match('/\bmove (?:the|our) (?:meeting|appointment|call|visit) (?:forward|back)\b/i', $text)) {
            return [
                'retry_prompt' => 'Do you mean earlier or later? Give the old and proposed times, and keep any uncertainty in your message.',
                'transfer_prompt' => 'Leo might change a dinner booking. Explain the possible change so a guest can arrive at the right time.',
            ];
        }
        if (preg_match('/^The reason I (called|phoned|wrote) was to ([^.!?;]+)\.$/iu', $text, $purpose)) {
            return [
                'strengths' => ['You give your listener a reason for contacting them.'],
                'natural_text' => 'I '.$purpose[1].' to '.$purpose[2].'.',
                'retry_prompt' => 'Start with what you did. Keep the reason immediately after it so the listener hears it sooner.',
                'transfer_prompt' => 'Leave Maya a voicemail about a lost scarf. Give the reason for your call in the opening sentence.',
            ];
        }
        if (preg_match('/^I would have [\p{L} -]+ if I had [\p{L} -]+\.$/iu', $text)) {
            return [
                'strengths' => ['“Would have” and “if I had” connect an imagined past action with the condition it depended on.'],
                'retry_prompt' => 'Start with the condition this time. Keep the imagined action separate from what actually happened.',
                'transfer_prompt' => 'Leo missed a concert. Imagine one thing he would have done differently if he had known about it earlier.',
            ];
        }
        if (preg_match('/^There (?:are|were) (two|three|four|five|several) [\p{L} -]+ (on|in|under|beside) the [\p{L} -]+\.$/iu', $text, $detail)) {
            return [
                'strengths' => ['“'.$detail[1].'” gives the amount and “'.$detail[2].'” helps the listener find the items.'],
                'retry_prompt' => 'Imagine Maya is looking for the items. Keep both how many and where they are.',
                'transfer_prompt' => 'Leo is setting a table. Tell him how many clean glasses are left and where to find them.',
            ];
        }
        if (preg_match('/^(?:We|They|I) met (?:outside|near|inside) [\p{L} -]+ at ([\p{L}\d: -]+)\.$/iu', $text, $meeting)) {
            return [
                'strengths' => ['You give a meeting place and add “at '.$meeting[1].'” to locate it in time.'],
                'retry_prompt' => 'Tell the same story starting with the time. Keep the meeting place unchanged.',
                'transfer_prompt' => 'Maya needs to collect a spare key. Give her a meeting place and a time in one message.',
            ];
        }
        if (preg_match('/\b(mum|jumper|programme|licence|centre)\b/iu', $text, $variant)) {
            return [
                'strengths' => ['“'.$variant[1].'” is an established English word. You can keep the variety of English you use.'],
                'retry_prompt' => 'Keep your word and meaning. Imagine a listener asks what “'.$variant[1].'” means here. Explain it in plain English.',
                'transfer_prompt' => 'A visitor asks Maya what she means by “queue”. Help her explain it using a situation at a café.',
            ];
        }

        return [];
    }
}
