<?php

namespace App\Learning;

/** The edition is part of a lesson's provenance. Published editions are immutable. */
final class TeachingLibrary
{
    public const EDITION = 'patterns-1';

    public static function cards(): array
    {
        static $cards;
        if ($cards === null) {
            $data = json_decode(file_get_contents(resource_path('curriculum/'.self::EDITION.'.json')), true, flags: JSON_THROW_ON_ERROR);
            $cards = array_column($data['patterns'], null, 'id');
            if ($data['version'] !== self::EDITION || count($cards) !== count($data['patterns'])) {
                throw new \LogicException('Invalid teaching edition or duplicate pattern identifier.');
            }
        }

        return $cards;
    }

    public static function lesson(string $id, string $setting): array
    {
        $card = self::cards()[$id];
        $review = Review::firstExercise($id);

        return ['edition' => self::EDITION, 'pattern' => $id, 'title' => $card['title'], 'difficulty' => $card['difficulty'],
            'explain' => $card['logic'], 'common_mistake' => $card['common_mistake'], 'rule' => $card['rule'], 'demonstrate' => ['before' => $card['incorrect'], 'after' => $card['correct']],
            'alternative' => $card['alternative'], 'limits' => $card['limitations'], 'regional' => $card['regional'],
            'retry' => $card['retry'], 'transfer' => $card[$setting === 'work' ? 'work' : 'everyday'],
            'revisit' => $card['revisit'], 'spaced_review_prompt' => $review, 'references' => $card['references'], 'lesson_id' => $card['lesson_id']];
    }
}
