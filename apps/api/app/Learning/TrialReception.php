<?php

namespace App\Learning;

final class TrialReception
{
    private static function card(string $skill, int $day, int $band): array
    {
        static $sets = [];
        $name = $skill === 'reading' ? 'trial-briefings' : 'trial-messages';
        $sets[$name] ??= file(resource_path("curriculum/$name.tsv"), FILE_IGNORE_NEW_LINES);

        return explode("\t", $sets[$name][$day * 3 + $band]);
    }

    public static function item(string $id, int $day, string $skill, string $level, string $phase): array
    {
        abort_unless($day < 14, 422);
        $rank = array_search($level, Bank::LEVELS, true);
        $band = intdiv($rank, 2);
        $other = ($day + 7) % 14;
        $fresh = self::card($skill, $other, $band);
        $card = $phase === 'transfer' ? $fresh : self::card($skill, $day, $band);
        [$stimulus, $prompt, $answer] = $card;
        $options = array_slice($card, 2, 3);
        usort($options, fn ($a, $b) => strcmp(hash('sha256', $id.$phase.$a), hash('sha256', $id.$phase.$b)));

        return ['id' => $id, 'skill' => $skill, 'level' => $level, 'descriptor' => Bank::ability($skill, $rank),
            'stimulus' => $stimulus, 'prompt' => $prompt, 'answer' => $answer, 'options' => $options, 'rationale' => $card[5], 'transfer' => $fresh[1]];
    }
}
