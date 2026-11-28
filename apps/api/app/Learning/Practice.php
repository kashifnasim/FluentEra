<?php

namespace App\Learning;

final class Practice
{
    public static function item(string $task, string $phase = 'initial'): array
    {
        if ($task === 'duration-speaking') {
            return ['id' => $task, 'skill' => 'speaking', 'level' => null, 'descriptor' => 'Explain a duration', 'prompt' => $phase === 'transfer' ? 'Tell a new colleague how long you have studied a subject.' : 'Tell a neighbour how long you have lived somewhere.', 'transfer' => 'Tell a new colleague how long you have studied a subject.'];
        }
        abort(422, 'Unknown practice task.');
    }
}
