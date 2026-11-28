<?php

namespace App\Learning;

final class Bank
{
    public const SKILLS = ['speaking', 'writing', 'listening', 'reading'];

    public const LEVELS = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

    public const VERSION = 'original-1';

    public const DESCRIPTORS = ['Identify or express one familiar detail', 'Exchange practical information', 'Connect a reason to a main point', 'Compare alternatives and constraints', 'Recognize or express a qualified position', 'Interpret or convey a nuanced implication'];

    public static function item(string $pool, string $skill, int $level): array
    {
        $id = implode('.', [self::VERSION, $pool, $skill, self::LEVELS[$level]]);
        $base = ['id' => $id, 'skill' => $skill, 'level' => self::LEVELS[$level], 'descriptor' => self::DESCRIPTORS[$level], 'license' => 'FluentEra original', 'calibration' => 'unreviewed'];
        if (in_array($skill, ['reading', 'listening'], true)) {
            $data = self::data('reception')[$pool][$skill][$level];
            [$stimulus,$prompt,$answer] = $data;
            $options = array_slice($data, 2);
            usort($options, fn ($a, $b) => strcmp(hash('sha256', $id.$a), hash('sha256', $id.$b)));

            return $base + compact('stimulus', 'prompt', 'answer', 'options');
        }
        $data = self::data('production');
        [$prompt,$anchor] = $data['tasks'][$level];
        $context = $data['contexts'][$pool][$skill];

        return $base + ['prompt' => sprintf($prompt, $context), 'anchor' => sprintf($anchor, $context)];
    }

    private static function data(string $name): array
    {
        static $cache = [];

        return $cache[$name] ??= json_decode(file_get_contents(resource_path("curriculum/$name.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function present(array $item): array
    {
        $public = array_intersect_key($item, array_flip(['id', 'skill', 'level', 'descriptor', 'prompt', 'options']));
        if ($item['skill'] === 'reading') {
            $public['passage'] = $item['stimulus'];
        }
        if ($item['skill'] === 'listening') {
            $public['audio'] = '/stimuli/'.$item['id'].'.mp3';
        }

        return $public;
    }

    public static function evaluate(array $item, string $answer): ?bool
    {
        if (isset($item['options'])) {
            abort_unless(in_array($answer, $item['options'], true), 422, 'Choose a listed response.');

            return $answer === $item['answer'];
        }

        // Synthetic reference responses are the entire scope of the fixture assessor.
        return trim($answer) === $item['anchor'] ? true : null;
    }
}
