<?php

namespace App\Learning;

final class Bank
{
    public const SKILLS = ['speaking', 'writing', 'listening', 'reading'];

    public const LEVELS = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

    public const VERSION = 'original-1';

    public const PERSONAL = 'personal-2';

    public static function assessmentEdition(): string
    {
        return config('learning.provider') === 'openai' ? self::PERSONAL : self::VERSION;
    }

    public const DESCRIPTORS = ['Identify or express one familiar detail', 'Exchange practical information', 'Connect a reason to a main point', 'Compare alternatives and constraints', 'Recognize or express a qualified position', 'Interpret or convey a nuanced implication'];

    private const ABILITIES = [
        'speaking' => ['Name a familiar detail aloud', 'Arrange a simple meeting', 'Give a connected reason', 'Compare alternatives in a short talk', 'Qualify a spoken recommendation', 'Reframe a disagreement with precision'],
        'writing' => ['Write a simple detail', 'Write a routine arrangement', 'Explain a suggested change', 'Write a comparative recommendation', 'Address a concern diplomatically', 'Qualify a complex proposal'],
        'listening' => ['Recognize a familiar spoken detail', 'Follow a routine instruction', 'Identify a reason or condition', 'Distinguish constraints in a proposal', 'Recognize a qualified opinion', 'Interpret implied criticism or metaphor'],
        'reading' => ['Locate an explicit detail', 'Follow a short practical instruction', 'Connect a detail to its purpose', 'Interpret a conditional argument', 'Identify limits on a claim', 'Interpret stance and unstated assumptions'],
    ];

    public static function ability(string $skill, int $index): string
    {
        return self::ABILITIES[$skill][$index];
    }

    public static function item(string $pool, string $skill, int $level, string $edition = self::VERSION): array
    {
        if (! in_array($edition, [self::VERSION, self::PERSONAL], true)) {
            throw new \UnexpectedValueException('Unknown curriculum edition.');
        }
        $id = implode('.', [$edition, $pool, $skill, self::LEVELS[$level]]);
        $base = ['id' => $id, 'skill' => $skill, 'level' => self::LEVELS[$level], 'descriptor' => self::ability($skill, $level), 'license' => 'FluentEra original', 'calibration' => 'unreviewed'];
        if (in_array($skill, ['reading', 'listening'], true)) {
            $data = self::data($edition === self::PERSONAL ? 'personal-reception' : 'reception')[$pool][$skill][$level];
            [$stimulus,$prompt,$answer] = $data;
            $options = array_slice($data, 2);
            usort($options, fn ($a, $b) => strcmp(hash('sha256', $id.$a), hash('sha256', $id.$b)));

            return $base + compact('stimulus', 'prompt', 'answer', 'options');
        }
        if ($edition === self::PERSONAL) {
            [$prompt,$anchor] = self::data('personal-production')[$pool][$skill][$level];

            return $base + compact('prompt', 'anchor');
        }
        $data = self::data('production');
        [$prompt,$anchor] = $data['tasks'][$level];
        $context = $data['contexts'][$pool][$skill];
        [$partial,$observation] = $data['partial_examples'][$level];

        return $base + ['prompt' => sprintf($prompt, $context), 'anchor' => sprintf($anchor, $context), 'partial' => sprintf($partial, $context), 'partial_observation' => $observation];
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
        return FixtureProvider::matchesReference($item, $answer);
    }
}
