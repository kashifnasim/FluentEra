<?php

namespace App\Operations;

use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/** Money is integer billionths of a US dollar. Unknown charges keep their full reservation. */
final class AiMeter
{
    public const RATES = [
        'gpt-5.4-mini-2026-03-17' => [750, 75, 4500],
        'gpt-5.4-2026-03-05' => [2500, 250, 15000],
    ];

    public static function connection(): Connection
    {
        $name = config('database.default');
        $settings = config("database.connections.$name");
        // Independent commits survive a worker crash or rollback of the learning transaction.
        abort_unless($settings['driver'] === 'pgsql' || app()->runningUnitTests(), 503, 'Live metering requires PostgreSQL.');
        config(['database.connections.ai_meter' => $settings]);

        return DB::connection('ai_meter');
    }

    public static function tag(string $value): string
    {
        return hash_hmac('sha256', $value, config('app.key'));
    }

    public static function reserve(User $user, string $purpose, string $operation, string $model, int $estimate): int
    {
        $db = self::connection();

        return $db->transaction(function () use ($db, $user, $purpose, $operation, $model, $estimate) {
            if ($db->getDriverName() === 'pgsql') {
                $db->select('select pg_advisory_xact_lock(73204011)');
            }
            $tag = self::tag($user->id);
            $key = self::tag("$tag/$purpose/$operation");
            $calls = $db->table('ai_calls');
            $prior = (clone $calls)->where('operation', $key)->latest('id')->first();
            abort_if($prior && str_starts_with($operation, 'evaluation/'), 409, 'This evaluation case already has a reservation. Choose a fresh run ID for an approved repeat.');
            abort_if($prior && (in_array($prior->state, ['pending', 'completed'], true) && now()->subMinute()->lt($prior->created_at)), 409, 'This request was already sent. Reopen the saved activity.');
            abort_if((clone $calls)->where('operation', $key)->count() >= 3, 429, 'The provider retry limit was reached.');
            $limits = [
                [(clone $calls), config('learning.ai.total_cents')],
            ];
            foreach (['day' => now()->utc()->startOfDay(), 'month' => now()->utc()->startOfMonth()] as $period => $start) {
                $recent = (clone $calls)->where('created_at', '>=', $start);
                $limits[] = [clone $recent, config("learning.budget.global_{$period}_cents")];
                $limits[] = [$recent->where('account_tag', $tag), config("learning.budget.user_{$period}_cents")];
            }
            foreach ($limits as [$query,$limit]) {
                $held = $query->sum(DB::raw('coalesce(invoice_nusd, usage_nusd, estimate_nusd)'));
                abort_if($estimate + $held > (int) $limit * 10000000, 429, 'The approved AI budget is unavailable.');
            }

            return $calls->insertGetId(['account_tag' => $tag, 'operation' => $key, 'purpose' => $purpose, 'model' => $model, 'state' => 'pending', 'estimate_nusd' => $estimate, 'created_at' => now()->utc()]);
        });
    }

    public static function finish(int $id, string $state, string $model, mixed $usage, int $start, mixed $responseId): void
    {
        $fields = ['state' => $state, 'latency_ms' => (int) ((hrtime(true) - $start) / 1000000)];
        if (is_string($responseId) && preg_match('/^resp_[A-Za-z0-9_-]{1,160}$/D', $responseId)) {
            $fields['provider_response_id'] = $responseId;
        }
        $input = $usage['input_tokens'] ?? null;
        $output = $usage['output_tokens'] ?? null;
        $cached = $usage['input_tokens_details']['cached_tokens'] ?? 0;
        if (is_int($input) && $input >= 0 && $input <= 1000000 && is_int($output) && $output >= 0 && $output <= 128000 && is_int($cached) && $cached >= 0 && $cached <= $input) {
            [$inRate,$cacheRate,$outRate] = self::RATES[$model];
            $fields += ['input_tokens' => $input, 'output_tokens' => $output, 'cached_tokens' => $cached,
                'usage_nusd' => ($input - $cached) * $inRate + $cached * $cacheRate + $output * $outRate];
        }
        self::connection()->table('ai_calls')->where('id', $id)->update($fields);
    }
}
