<?php

namespace App\Learning;

final class Practice
{
    public static function item(string $task, string $phase = 'initial'): array
    {
        if (preg_match('/^workshop\.(\d+)$/D', $task, $match)) {
            return Workshop::item((int) $match[1], $phase);
        }
        if ($task === 'duration-speaking') {
            return ['id' => $task, 'skill' => 'speaking', 'level' => null, 'descriptor' => 'Explain a duration', 'prompt' => $phase === 'transfer' ? 'Tell a new colleague how long you have studied a subject.' : 'Tell a neighbour how long you have lived somewhere.', 'transfer' => 'Tell a new colleague how long you have studied a subject.'];
        }
        abort_unless(preg_match('/^(practice|community)\.(speaking|writing|listening|reading)\.(A1|A2|B1|B2|C1|C2)$/D', $task, $m), 422, 'Unknown practice task.');
        $index = array_search($m[3], Bank::LEVELS, true);
        $transfer = Bank::item('transfer', $m[2], $index);
        $item = $phase === 'transfer' ? $transfer : Bank::item($m[1], $m[2], $index);

        return array_merge($item, ['id' => $task, 'transfer' => $transfer['prompt']]);
    }

    public static function prompt(array $item, array $profile): string
    {
        $prompt = $item['prompt'];
        if (in_array($item['skill'], ['speaking', 'writing'], true) && ! empty($profile['interests'])) {
            $prompt .= ' If it fits, use an example from your interests: '.$profile['interests'].'.';
        }

        return $prompt;
    }

    public static function present(string $task): array
    {
        $item = self::item($task);
        $view = Bank::present($item);
        // Static listening assets retain the bank ID. Task IDs are separate from asset IDs.
        if ($item['skill'] === 'listening') {
            $view['audio'] = '/stimuli/'.Bank::VERSION.'.'.$task.'.mp3';
        }
        $view['transfer'] = $item['transfer'];
        $view += array_intersect_key($item, array_flip(['example', 'model_audio', 'picture']));
        if (isset($item['options'])) {
            $secondary = self::item($task, 'transfer');
            $view['transfer_item'] = Bank::present($secondary);
            if ($item['skill'] === 'listening') {
                $view['caption'] = $item['stimulus'];
                $view['transfer_item']['caption'] = $secondary['stimulus'];
                $view['transfer_item']['audio'] = '/stimuli/'.Bank::VERSION.'.'.preg_replace('/^[^.]+/', 'transfer', $task).'.mp3';
            }
        }

        return $view;
    }

    public static function comprehension(array $item, string $response): array
    {
        $met = Bank::evaluate($item, $response);

        return ['provider' => 'keyed-1', 'rubric' => 'comprehension-1', 'strengths' => [$met ? 'Your choice matches the passage.' : 'Look again at the detail that distinguishes the options.'],
            'issues' => [], 'corrected_text' => null, 'natural_text' => null, 'articulate_text' => null,
            'explanation' => 'The supported answer is “'.$item['answer'].'”. The source says “'.$item['stimulus'].'”',
            'retry_prompt' => 'Read or listen again, then choose the supported answer.', 'transfer_prompt' => $item['transfer'], 'evidence_limitations' => []];
    }
}
