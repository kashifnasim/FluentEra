<?php

namespace App\Learning;

final class TrialWriting
{
    // Keep slot 1 available to previously saved plans. New day-two plans use the conversation.
    public const PASS_ON_NEWS = 14;

    private const MOVES = [
        'Use a short sentence naming one useful detail.',
        'Include a concrete arrangement and what the reader should do next.',
        'Connect your main point to a reason and give the reader a clear next step.',
        'Offer two workable options and explain a constraint that affects your suggestion.',
        'Acknowledge one possible concern and qualify your recommendation without losing the main point.',
        'Distinguish what is known from what you infer. Make the next step clear while preserving the relationship.',
    ];

    public static function item(string $id, int $day, string $level, string $phase): array
    {
        $scenarios = json_decode(file_get_contents(resource_path('curriculum/trial-writing.json')), true, flags: JSON_THROW_ON_ERROR);
        abort_unless(isset($scenarios[$day]), 422);
        $rank = array_search($level, Bank::LEVELS, true);
        [$initial, $fresh] = $scenarios[$day];
        $transfer = $fresh.' '.self::MOVES[$rank];

        return ['id' => $id, 'skill' => 'writing', 'level' => $level, 'descriptor' => Bank::ability('writing', $rank),
            'prompt' => $phase === 'transfer' ? $transfer : $initial.' '.self::MOVES[$rank], 'transfer' => $transfer];
    }
}
