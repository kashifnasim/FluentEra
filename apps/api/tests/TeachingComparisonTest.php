<?php

namespace Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

final class TeachingComparisonTest extends TestCase
{
    public function test_blinded_pair_replay_ratings_and_partial_cost_coverage(): void
    {
        $directory = app()->bootstrapPath('cache/study-'.bin2hex(random_bytes(8)));
        mkdir($directory, 0700);
        $record = "$directory/first";
        $second = "$directory/second";
        $packet = "$directory/packet";
        $script = base_path('../../scripts/compare-teaching');
        $args = ['--cases' => 'a1-1,c2-3', '--record' => $record];
        try {
            Artisan::call('learning:evaluate', $args);
            Artisan::call('learning:evaluate', array_merge($args, ['--responses' => $record, '--record' => $second]));
            $compare = fn (array $extra) => new Process([$script, $record, $second, ...$extra]);
            $run = $compare(['--review-dir', $packet]);
            $run->mustRun();
            $summary = json_decode($run->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(2, $summary['paired']);
            $this->assertSame([], $summary['changed_flags']);
            $this->assertNull($summary['arms'][0]['median_ms']);
            $this->assertSame('replay', $summary['arms'][1]['source']);
            $this->assertSame(0600, fileperms("$packet/private-key.json") & 0777);
            $sheet = json_decode(file_get_contents("$packet/worksheet.json"), true, flags: JSON_THROW_ON_ERROR);
            $this->assertArrayNotHasKey('rubric', $sheet[0]['responses'][0]);
            $this->assertArrayNotHasKey('provider', $sheet[0]['responses'][0]);
            $this->assertNotSame(0, $compare(['--rated', $packet, "$packet/worksheet.json"])->run());
            foreach ($sheet as &$case) {
                foreach ($case['judgments'] as &$arm) {
                    $arm = array_fill_keys(array_keys($arm), 'sound');
                }
                unset($arm);
                $case['rationale'] = ['Synthetic test judgment A.', 'Synthetic test judgment B.'];
            }
            unset($case);
            file_put_contents("$directory/rated", json_encode($sheet, JSON_THROW_ON_ERROR));
            $rated = $compare(['--rated', $packet, "$directory/rated"]);
            $rated->mustRun();
            $this->assertSame(2, json_decode($rated->getOutput(), true)['review'][0]['grammar']['sound']);
            $rows = array_map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), file($second));
            $row = $rows[0];
            $row['source'] = 'provider';
            $row['run_id'] = 'simulated-call';
            $row['feedback'] = null;
            $row['findings'] = ['incomplete_call'];
            $row['measurement'] = ['id' => 5, 'state' => 'invalid', 'provider_response_id' => 'resp_synthetic', 'latency_ms' => 25, 'usage_nusd' => 15, 'invoice_nusd' => null];
            file_put_contents($second, json_encode($row, JSON_THROW_ON_ERROR).PHP_EOL);
            file_put_contents("$directory/ledger", json_encode([['id' => 5, 'model' => $row['model'], 'provider_response_id' => 'resp_synthetic', 'invoice_nusd' => 12]]));
            $partial = $compare(['--ledger', "$directory/ledger"]);
            $partial->mustRun();
            $result = json_decode($partial->getOutput(), true);
            $this->assertSame(0, $result['paired']);
            $this->assertSame(['c2-3'], $result['arms'][1]['unattempted']);
            $this->assertSame(12, $result['arms'][1]['invoiced_nusd']);
            $this->assertSame(15, $result['arms'][1]['token_cost_nusd']);
            $this->assertSame(25, $result['arms'][1]['p95_ms']);
            file_put_contents($second, json_encode($row, JSON_THROW_ON_ERROR).PHP_EOL, FILE_APPEND);
            $this->assertNotSame(0, $compare([])->run());
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
