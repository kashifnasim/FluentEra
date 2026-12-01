<?php

namespace App\Learning;

/** Offline experiment. Evidence maps are keyed by the exact text and regional checker. */
final class HybridCoach
{
    public const VARIETIES = ['en-CA', 'en-GB', 'en-US'];

    public static function disputed(array $context): bool
    {
        return ($context['disputed'] ?? false) || ($context['wording_disputed'] ?? false) || ($context['recognition'] ?? '') === 'disputed';
    }

    public static function decide(string $source, array $context, string $decision, array $feedback, array $checks): array
    {
        $turn = ['action' => 'withhold', 'correction' => null, 'question' => null, 'evidence' => []];
        if (self::disputed($context)) {
            return array_replace($turn, ['action' => 'clarify', 'question' => 'Which words did you intend to say?']);
        }
        if (in_array($decision, ['ambiguous_meaning', 'uncertain_transcript'], true)) {
            return array_replace($turn, ['action' => 'clarify', 'question' => $feedback['retry_prompt']]);
        }
        $context['precise_message'] = $context['precision_needed'] ?? $context['precise_message'] ?? false;
        $reading = GroundedCoach::turn($source, $context);
        if ($reading['action'] === 'clarify') {
            return array_replace($turn, ['action' => 'clarify', 'question' => $reading['question']]);
        }
        // An independent nomination can challenge a missed error. Abstain if multiple alternatives survive.
        if ($decision === 'correct') {
            $nominations = [];
            foreach ($checks[$source][$context['variety'] ?? 'en-US'] ?? [] as $match) {
                foreach ($match['suggestions'] as $suggestion) {
                    if (self::articleOnly($source, $suggestion) && self::agreement($source, $suggestion, $checks)) {
                        $nominations[$suggestion] = ['excerpt' => $source, 'correction' => $suggestion];
                    }
                }
            }
            if (count($nominations) === 1) {
                $decision = 'grammar_error';
                $feedback = ['corrected_text' => array_key_first($nominations), 'issues' => array_values($nominations)];
                $turn['recognizer'] = 'languagetool';
            }
        }
        if ($decision !== 'grammar_error') {
            return array_replace($turn, ['action' => 'no_edit']);
        }
        if (empty($feedback['issues']) || ! is_string($feedback['corrected_text'] ?? null)) {
            return $turn;
        }
        $edits = [];
        $verified = true;
        foreach ($feedback['issues'] as $issue) {
            $cue = $issue['excerpt'];
            if ($cue === '' || substr_count($source, $cue) !== 1 || isset($edits[$cue])) {
                return $turn;
            }
            $edits[$cue] = $issue['correction'];
            $proposal = str_replace($cue, $issue['correction'], $source);
            $rules = self::agreement($source, $proposal, $checks);
            $proof = null;
            $pattern = null;
            // Quoted examples and repairs proposed as wording changes require a reader.
            if (! preg_match('/["“”‘]|(?:^|\s)\x27|\x27(?:\s|$)/u', $source)) {
                $local = RecognitionCoach::turn($source, $context, ['decision' => 'grammar_error', 'pattern' => 'other', 'cue' => $cue, 'correction' => $proposal]);
                if ($local['correction'] === $proposal && $local['proof'] !== null) {
                    $proof = $local['proof'];
                    $pattern = $local['pattern'];
                } elseif ($rules && self::articleOnly($source, $proposal)) {
                    $proof = 'indefinite_article_same_noun';
                    $pattern = 'article_sound';
                }
            }
            $turn['evidence'][] = ['cue' => $cue, 'proposal' => $proposal, 'shared_rules' => $rules, 'semantic_proof' => $proof, 'pattern' => $pattern];
            $verified = $verified && $proof !== null;
        }
        if ($verified && strtr($source, $edits) === $feedback['corrected_text']) {
            $turn['action'] = 'verified';
            $turn['correction'] = $feedback['corrected_text'];
        }

        return $turn;
    }

    public static function articleOnly(string $source, string $proposal): bool
    {
        preg_match_all('/\b(?:a|an)\b/iu', $source, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as [$old,$offset]) {
            $new = strtolower($old) === 'a' ? 'an' : 'a';
            if ($old[0] === 'A') {
                $new = ucfirst($new);
            }
            // Silent h, initialisms, proper names and numeric readings can vary by speaker.
            if (! preg_match('/^ [a-z]+\\b/', substr($source, $offset + strlen($old))) || preg_match('/^ h/i', substr($source, $offset + strlen($old)))) {
                continue;
            }
            if (substr_replace($source, $new, $offset, strlen($old)) === $proposal) {
                return true;
            }
        }

        return false;
    }

    private static function agreement(string $before, string $after, array $checks): array
    {
        $shared = null;
        foreach (self::VARIETIES as $locale) {
            if (! isset($checks[$before][$locale],$checks[$after][$locale])) {
                return [];
            }
            $remaining = array_column($checks[$after][$locale], 'rule');
            $found = [];
            foreach ($checks[$before][$locale] as $match) {
                if (in_array($after, $match['suggestions'], true) && ! in_array($match['rule'], $remaining, true)) {
                    $found[] = $match['rule'];
                }
            }
            $shared = $shared === null ? $found : array_intersect($shared, $found);
        }

        return array_values(array_unique($shared ?? []));
    }

    public static function teach(array $turn, string $setting): array
    {
        $lessons = [];
        if ($turn['action'] === 'verified') {
            foreach ($turn['evidence'] as $edit) {
                $pattern = $edit['pattern'];
                if ($pattern !== null && isset(TeachingLibrary::cards()[$pattern]) && ! isset($lessons[$pattern])) {
                    $lesson = TargetPractice::forLesson(TeachingLibrary::lesson($pattern, $setting), $turn['correction'], $setting);
                    // Research prompts and a delayed probe replace the older generic transfer.
                    unset($lesson['transfer'],$lesson['revisit'],$lesson['spaced_review_prompt']);
                    $lessons[$pattern] = ['lesson' => $lesson, 'practice' => TransferSession::prompt($pattern, $turn['correction'])];
                }
            }
        }

        return $turn + ['lessons' => $lessons];
    }
}
