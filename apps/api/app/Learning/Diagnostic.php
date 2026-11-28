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
            // At a reversal, collect a lower neighbouring item to corroborate the boundary.
            $seen = array_column($entries, 'level');
            if (isset(Bank::LEVELS[$level]) && in_array(Bank::LEVELS[$level], $seen, true) && $last['met'] === true) {
                $level = array_search($last['level'], Bank::LEVELS, true) - 1;
            }
            if ($level < 0 || $level > 5 || in_array(Bank::LEVELS[$level], $seen, true)) {
                return null;
            }
        }

        return Bank::item($run->pool, $skill, $level);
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
            $results[$skill] = ['range' => $range, 'reason' => $range ? 'Limited independent evidence on neighbouring tasks. This fixture estimate is uncalibrated.' : 'Insufficient independent evidence at neighbouring levels.',
                'observations' => array_map(fn ($e) => ['task' => $e['item'], 'observed' => $e['observation'], 'at' => $e['at'], 'excerpt' => $e['excerpt']], $entries),
                'next' => Bank::ability($skill, min(5, ($levels ? max($levels) : 1) + 1)), 'rubric' => 'skill-1', 'provider' => 'fixture-1',
                'limitations' => $skill === 'speaking' ? ['Interaction, pronunciation, timing and intonation are unassessed.'] : []];
        }

        return $results;
    }
}
