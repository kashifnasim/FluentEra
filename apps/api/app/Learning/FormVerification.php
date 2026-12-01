<?php

namespace App\Learning;

/** Independent form checks for the research coach. Each proof licenses one surface change. */
final class FormVerification
{
    // Only unambiguous forms. For example, "saw" can itself be a base verb.
    private const PAST = ['brought' => 'bring', 'bought' => 'buy', 'went' => 'go', 'took' => 'take', 'wrote' => 'write',
        'chose' => 'choose', 'ate' => 'eat', 'drove' => 'drive', 'gave' => 'give', 'drank' => 'drink', 'spoke' => 'speak'];

    public static function check(string $text): ?array
    {
        // Single unquoted assertion. Exclude metalinguistic or coordinated material outside this proof.
        if (! preg_match('/\A[\p{L}\p{M}0-9 ’\x27,-]+[.!]?\z/u', $text) || preg_match('/(?:^|\s)[‘\x27]|[’\x27](?:\s|$)/u', $text)) {
            return null;
        }
        $subject = '(?:(?:[Tt]he|[Oo]ur|[Mm]y) [a-z]+(?: [a-z]+)?|[A-Z][a-z]*|you|we|they|she|he|it)';
        $past = implode('|', array_keys(self::PAST));
        if (preg_match("/^$subject (?:did not|didn[’']t) ($past)\\b/u", $text, $m, PREG_OFFSET_CAPTURE)) {
            [$verb, $offset] = $m[1];

            return self::edit($text, $offset, $verb, self::PAST[$verb], 'past_negative', 'did_base');
        }
        // The subject can be a phrase. The proof never replaces the modal or touches its condition.
        if (preg_match("/^$subject (?:would|could|should|may|might)(?: not)? (has) (?=[a-z]+(?:ed|en)\\b|(?:been|gone|done|left|lost|won|sent|met|made|read|put|run|come|bought|caught|built)\\b)/u", $text, $m, PREG_OFFSET_CAPTURE)) {
            return self::edit($text, $m[1][1], 'has', 'have', 'possible_past', 'modal_have');
        }
        // This is a verified form outside the lesson library. Restrict to an unmistakable bare verb.
        if (preg_match("/^$subject (?:must|should|might|could|would|can)(?: not)? (to )(?:arrive|depart|postpone|deliver|bring|wait|leave|return)(?=[ .!]|$)/u", $text, $m, PREG_OFFSET_CAPTURE)) {
            return self::edit($text, $m[1][1], 'to ', '', null, 'modal_bare');
        }

        return null;
    }

    private static function edit(string $text, int $offset, string $old, string $new, ?string $pattern, string $proof): array
    {
        return ['correction' => substr_replace($text, $new, $offset, strlen($old)), 'pattern' => $pattern, 'proof' => $proof];
    }

    /** Check the source cue covers the actual changed word, even if that word also occurs elsewhere. */
    public static function covers(string $text, string $repair, ?string $cue): bool
    {
        if ($cue === null || trim($cue) === '' || mb_strlen($cue) > 120 || substr_count($text, $cue) !== 1) {
            return false;
        }
        $start = strpos($text, $cue);
        $stop = $start + strlen($cue);
        if (preg_match('/[\p{L}\p{N}]$/u', substr($text, 0, $start)) && preg_match('/^[\p{L}\p{N}]/u', $cue)
            || preg_match('/[\p{L}\p{N}]$/u', $cue) && preg_match('/^[\p{L}\p{N}]/u', substr($text, $stop))) {
            return false;
        }
        // Preserve both boundaries exactly. Deleting a word between spaces can join its two separators.
        $prefix = substr($text, 0, $start);
        $suffix = substr($text, $stop);
        if (str_ends_with($prefix, ' ') && str_starts_with($suffix, ' ') && $repair === $prefix.substr($suffix, 1)) {
            return true;
        }

        return $repair !== $text && str_starts_with($repair, $prefix) && str_ends_with($repair, $suffix)
            && strlen($prefix) + strlen($suffix) <= strlen($repair);
    }
}
