<?php

namespace App\Learning;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class DeviceSpeech
{
    // JSON object order and equivalent numbers do not distinguish a retry. List order and text do.
    public static function same(?array $stored, ?array $submitted): bool
    {
        if ($stored === null || $submitted === null) {
            return $stored === $submitted;
        }

        return json_encode(self::orderKeys($stored), JSON_THROW_ON_ERROR) === json_encode(self::orderKeys($submitted), JSON_THROW_ON_ERROR);
    }

    private static function orderKeys(array $fields): array
    {
        if (! array_is_list($fields)) {
            ksort($fields, SORT_STRING);
        }
        foreach ($fields as $key => $value) {
            if (is_array($value)) {
                $fields[$key] = self::orderKeys($value);
            }
        }

        return $fields;
    }

    // Every value is a client observation. This schema accepts no media, file URI or model instructions.
    public static function read(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }
        if (! is_array($value) || strlen(json_encode($value, JSON_THROW_ON_ERROR)) > 65536) {
            throw ValidationException::withMessages(['speech' => 'Speech observations exceed the supported format or size.']);
        }
        $validated = Validator::make(['speech' => $value], [
            'speech' => 'required|array:version,engine,transcript,segments,duration,speakingSeconds,wordCount,wpm,pauseDurations,longestPause,speechToSilence,confidence,fillers,repetitions',
            'speech.version' => 'required|in:local-speech-1,local-speech-2',
            'speech.engine' => 'required|in:apple-analyzer,apple-legacy',
            'speech.transcript' => 'required|string|max:3000',
            'speech.duration' => 'required|numeric:strict|min:0.001|max:91',
            'speech.speakingSeconds' => 'required|numeric:strict|min:0|lte:speech.duration',
            'speech.wordCount' => 'required|integer:strict|min:1|max:600',
            'speech.wpm' => 'required|numeric:strict|min:0|max:36000',
            'speech.longestPause' => 'required|numeric:strict|min:0|lte:speech.duration',
            'speech.speechToSilence' => 'nullable|numeric:strict|min:0|max:10000',
            'speech.confidence' => 'nullable|numeric:strict|between:0,1',
            'speech.segments' => 'present|array|list|max:600',
            'speech.segments.*' => 'required|array:text,start,end,confidence',
            'speech.segments.*.text' => 'required|string|max:3000',
            'speech.segments.*.start' => 'required|numeric:strict|min:0|lte:speech.duration',
            'speech.segments.*.end' => 'required|numeric:strict|min:0|lte:speech.duration',
            'speech.segments.*.confidence' => 'nullable|numeric:strict|between:0,1',
            'speech.pauseDurations' => 'present|array|list|max:360',
            'speech.pauseDurations.*' => 'required|numeric:strict|min:0.25|lte:speech.duration',
            'speech.fillers' => 'present|array:um,uh,erm,er',
            'speech.fillers.*' => 'required|integer:strict|min:1|max:600',
            'speech.repetitions' => 'present|array|max:300',
            'speech.repetitions.*' => 'required|integer:strict|min:1|max:600',
        ])->validate()['speech'];
        $lastStart = 0;
        foreach ($validated['segments'] as $piece) {
            if ($piece['start'] < $lastStart || $piece['start'] > $piece['end']) {
                throw ValidationException::withMessages(['speech' => 'Invalid segment timing.']);
            }
            $lastStart = $piece['start'];
        }
        $word = "(?:[\\p{L}\\p{M}]+(?:['’][\\p{L}\\p{M}]+)*|\\p{Nd}+(?:[.,]\\p{Nd}+)*)";
        foreach (array_keys($validated['repetitions']) as $phrase) {
            if (mb_strlen((string) $phrase) > 120 || ! preg_match("/^{$word}(?: {$word}){0,2}$/uD", (string) $phrase)) {
                throw ValidationException::withMessages(['speech' => 'Invalid repeated phrase.']);
            }
        }
        $d = (float) $validated['duration'];
        $pauses = $validated['pauseDurations'];
        if (abs($validated['wpm'] - 60 * $validated['wordCount'] / $d) > 0.1
            || abs($validated['longestPause'] - ($pauses ? max($pauses) : 0)) > 0.01 || array_sum($pauses) + $validated['speakingSeconds'] > $d + 0.02) {
            throw ValidationException::withMessages(['speech' => 'Inconsistent speech measurements.']);
        }

        return $validated;
    }
}
