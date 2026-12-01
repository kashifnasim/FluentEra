<?php

namespace App\Learning;

use UnexpectedValueException;

/** Research candidate. Recognition is a hypothesis. A model's category never authorises an edit. */
final class RecognitionCoach
{
    public static function turn(string $text, array $context = [], ?array $observation = null): array
    {
        $setting = $context['setting'] ?? 'everyday';
        $context['wording_disputed'] = ($context['wording_disputed'] ?? false) || ($context['recognition'] ?? '') === 'disputed';
        $decision = $observation['decision'] ?? null;
        if ($observation !== null && (! in_array($decision, [...CoachDecision::TYPES, 'unsupported'], true)
            || ! is_string($observation['pattern'] ?? null) || ! array_key_exists('cue', $observation)
            || ($observation['cue'] !== null && ! is_string($observation['cue']))
            || (isset($observation['correction']) && ! is_string($observation['correction'])))) {
            throw new UnexpectedValueException('Invalid research observation.');
        }
        if (($context['study_request'] ?? false) && ! isset($context['requested_pattern']) && $observation !== null) {
            $context['requested_pattern'] = $observation['pattern'];
        }
        $local = GroundedCoach::turn($text, $context);
        $out = ['action' => $local['action'], 'recognition' => $decision ?? 'undetermined', 'proof' => null,
            'teaching_source' => null, 'pattern' => null, 'correction' => null, 'question' => $local['question'], 'lesson' => null];
        if ($local['action'] === 'clarify') {
            return $out;
        }
        if ($local['action'] === 'requested_lesson' || $local['action'] === 'outside_library') {
            return array_replace($out, ['lesson' => $local['lesson'], 'pattern' => $local['pattern'], 'teaching_source' => $local['lesson']['edition'] ?? null]);
        }
        $out['action'] = 'abstain';
        if ($observation !== null && ! in_array($decision, ['grammar_error', 'unsupported'], true)) {
            // Reuse the frozen decision handler for a material, source-anchored ambiguity or an explicit lesson.
            $signal = ['decision' => $decision, 'pattern' => isset(TeachingLibrary::cards()[$observation['pattern']]) ? $observation['pattern'] : 'none', 'cue' => $observation['cue']];
            $r = GroundedCoach::turn($text, $context, $signal);

            return array_replace($out, ['action' => $r['action'], 'lesson' => $r['lesson'], 'question' => $r['question'], 'pattern' => $r['pattern'], 'teaching_source' => $r['lesson']['edition'] ?? null]);
        }

        $proof = $local['correction'] !== null
            ? ['correction' => $local['correction'], 'pattern' => $local['pattern'], 'proof' => 'frozen_local']
            : FormVerification::check($text);
        if ($proof === null || ($observation !== null && (! FormVerification::covers($text, $proof['correction'], $observation['cue'])
            || (isset($observation['correction']) && $observation['correction'] !== $proof['correction'])))) {
            $out['action'] = $observation === null ? 'abstain' : 'unverified_error';

            return $out;
        }
        $pattern = $proof['pattern'];
        $lesson = isset(TeachingLibrary::cards()[$pattern]) ? TargetPractice::forLesson(TeachingLibrary::lesson($pattern, $setting), $proof['correction'], $setting) : null;

        return array_replace($out, $proof, ['recognition' => $decision ?? 'local_form', 'action' => $lesson ? 'teach' : 'verified_form_only',
            'lesson' => $lesson, 'teaching_source' => $lesson['edition'] ?? null]);
    }
}
