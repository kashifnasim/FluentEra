<?php

namespace App\Learning;

use DateTimeImmutable;

/** Offline teaching trial. Keep answer keys and future prompts out of the learner view. */
final class TransferSession
{
    private static function material(string $pattern, string $repair): ?array
    {
        static $cards;
        $cards ??= json_decode(file_get_contents(resource_path('curriculum/transfer-2.json')), true, flags: JSON_THROW_ON_ERROR);
        if ($pattern !== 'possible_past') {
            return $cards[$pattern] ?? null;
        }
        if (! preg_match("/\b(would|could|should|might|may)( not|n[’']t)? have\b/iu", $repair, $m)) {
            return null;
        }
        $modal = strtolower($m[1]);
        $negative = ! empty($m[2]);
        $meaning = match ($modal) {
            'might','may' => $negative ? 'Leave open whether a visitor missed the opening.' : 'Offer a possible explanation for an empty seat. Leave what happened open.',
            'would' => $negative ? 'Imagine a different past outcome in which a visitor did not attend.' : 'Imagine what a visitor would have done under a different condition.',
            'could' => $negative ? 'The only entrance was sealed. Explain why entry was impossible then.' : 'Choose the reading you meant earlier: a past opportunity or a possible explanation. Describe a new event with that reading.',
            'should' => 'Choose the reading you meant earlier: advice in hindsight or an expectation. Apply it to a missed opening.',
        };
        $stem = $modal.($negative ? ' not' : '');
        $condition = preg_match('/\b(if|unless|without|provided|otherwise)\b/iu', $repair) ? ' Include what the outcome depended on.' : '';

        return ['scene' => 'At a museum opening, reconstruct a past event.', 'frames' => [
            ['prompt' => 'The visitor '.$stem.' ___ arrived earlier.', 'accept' => ['have']],
            ['prompt' => 'The visitor '.$stem.' have ___ earlier. Use the verb “leave”.', 'accept' => ['left']],
        ], 'production' => $meaning.$condition.' Write your own complete message using '.$stem.' and a completed action.',
            'delayed' => 'A neighbour asks what happened at yesterday’s cancelled concert. Send a short voice message giving your view of the events.'];
    }

    public static function prompt(string $pattern, string $repair): ?array
    {
        $card = self::material($pattern, $repair);

        return $card === null ? null : ['edition' => 'transfer-2', 'scene' => $card['scene'],
            'frames' => array_column($card['frames'], 'prompt'), 'production' => $card['production']];
    }

    public static function review(string $pattern, string $repair, array $slots, string $production): array
    {
        $card = self::material($pattern, $repair);
        if ($card === null) {
            return ['state' => 'unavailable'];
        }
        foreach ($card['frames'] as $i => $frame) {
            $choice = mb_strtolower(trim(str_replace('’', "'", (string) ($slots[$i] ?? ''))));
            if (! in_array($choice, array_map(fn ($s) => mb_strtolower(str_replace('’', "'", $s)), $frame['accept']), true)) {
                return ['state' => 'revisit_choice', 'prompt' => $frame['prompt']];
            }
        }

        return ['state' => trim($production) === '' ? 'awaiting_own_message' : 'awaiting_teacher_review', 'prompt' => $card['production']];
    }

    public static function delayed(string $pattern, string $repair, DateTimeImmutable $completed, DateTimeImmutable $now): ?string
    {
        if ($now->getTimestamp() - $completed->getTimestamp() < 72 * 3600) {
            return null;
        }

        return self::material($pattern, $repair)['delayed'] ?? null;
    }
}
