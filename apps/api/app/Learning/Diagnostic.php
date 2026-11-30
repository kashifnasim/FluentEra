<?php

namespace App\Learning;

use App\Models\AssessmentRun;

final class Diagnostic
{
    public static function next(AssessmentRun $run, string $skill): ?array
    {
        $entries = $run->evidence[$skill] ?? [];
        if ($run->finished_at || count($entries) >= 4) {
            return null;
        }
        $level = 2;
        if ($entries) {
            $last = end($entries);
            if ($last['skipped'] || $last['met'] === null) {
                return null;
            }
            $level = array_search($last['level'], Bank::LEVELS, true) + ($last['met'] === true ? 1 : -1);
            $seen = array_column($entries, 'level');
            if (isset(Bank::LEVELS[$level]) && in_array(Bank::LEVELS[$level], $seen, true)) {
                $supported = array_column(array_filter($entries, fn ($entry) => $entry['met'] === true), 'level');
                if (count($supported) !== 1) {
                    return null;
                }
                $level = array_search($supported[0], Bank::LEVELS, true) - 1;
            }
            if (! isset(Bank::LEVELS[$level]) || in_array(Bank::LEVELS[$level], $seen, true)) {
                return null;
            }
        }

        return Bank::item($run->pool, $skill, $level, $run->bank_edition ?? Bank::VERSION);
    }

    public static function results(array $evidence): array
    {
        $results = [];
        foreach (Bank::SKILLS as $skill) {
            $entries = $evidence[$skill] ?? [];
            $positive = array_values(array_filter($entries, fn ($e) => $e['met'] === true));
            $levels = array_map(fn ($e) => array_search($e['level'], Bank::LEVELS, true), $positive);
            sort($levels);
            $range = null;
            if (count($levels) >= 2) {
                $high = end($levels);
                $previous = prev($levels);
                if ($high - $previous === 1) {
                    $range = [Bank::LEVELS[$previous], Bank::LEVELS[$high]];
                }
            }
            $results[$skill] = ['range' => $range, 'reason' => $range ? 'Limited independent evidence on neighbouring tasks. This estimate is uncalibrated.' : 'Insufficient independent evidence at neighbouring levels.',
                'observations' => array_map(fn ($e) => ['task' => $e['item'], 'observed' => $e['observation'], 'at' => $e['at'], 'excerpt' => $e['excerpt']], $entries),
                'next' => Bank::ability($skill, min(5, ($levels ? max($levels) : 1) + 1)), 'rubric' => 'skill-1', 'provider' => implode(', ', array_unique(array_column($entries, 'provider'))) ?: ($entries ? 'fixture-1' : 'unassessed'),
                'limitations' => $skill === 'speaking' ? ['Interaction, pronunciation, timing and intonation are unassessed.'] : []];
        }

        return $results;
    }
}
