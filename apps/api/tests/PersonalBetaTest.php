<?php

namespace Tests;

use App\Learning\Bank;
use App\Models\User;
use App\Operations\AiMeter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

final class PersonalBetaTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private const MODEL = 'gpt-5.4-mini-2026-03-17';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->owner = User::create(['email' => 'beta@example.test', 'password' => 'synthetic-password']);
        $this->owner->forceFill(['email_verified_at' => now(), 'profile' => ['adult' => true, 'ai' => true, 'external_ai' => true, 'microphone' => true]])->save();
        Sanctum::actingAs($this->owner);
        config(['app.debug' => false, 'learning.provider' => 'openai', 'learning.owner_id' => $this->owner->id, 'learning.billing' => 'personal', 'learning.ai.approved' => true, 'learning.ai.total_cents' => 100, 'learning.ai.key' => 'synthetic-test-key']);
        if (AiMeter::connection()->getDriverName() === 'sqlite') {
            $migration = require database_path('migrations/2026_11_30_000010_personal_beta.php');
            AiMeter::connection()->getSchemaBuilder()->create('ai_calls', $migration::columns(...));
            $reconciliation = require database_path('migrations/2026_11_30_000011_provider_response_id.php');
            AiMeter::connection()->getSchemaBuilder()->table('ai_calls', $reconciliation::columns(...));
        }
    }

    private function response(array $json, string $model = self::MODEL)
    {
        return Http::response(['id' => 'resp_synthetic', 'status' => 'completed', 'model' => $model, 'usage' => ['input_tokens' => 400, 'output_tokens' => 100, 'input_tokens_details' => ['cached_tokens' => 40]],
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($json, JSON_THROW_ON_ERROR)]]]]]);
    }

    private function attempt(): array
    {
        return ['task' => 'workshop.0', 'phase' => 'initial', 'request_id' => (string) Str::uuid(), 'answer' => 'Yesterday I walk home.'];
    }

    private function feedback(): array
    {
        return ['strengths' => ['You state when the action happened.'], 'issues' => [['excerpt' => 'walk', 'correction' => 'walked', 'category' => 'past_time', 'explanation' => 'Yesterday places the walk in the past.']],
            'natural_text' => 'I walked home yesterday.', 'articulate_text' => null, 'framework' => null, 'retry_prompt' => 'Repeat the sentence with the past verb.', 'transfer_prompt' => 'Tell a friend about another walk last week.', 'evidence_limitations' => []];
    }

    public function test_evaluation_preflight_matches_the_reserved_request_and_failed_calls_stop_the_arm(): void
    {
        $path = app()->bootstrapPath('cache/testing-arm-'.bin2hex(random_bytes(8)));
        $args = ['--model' => self::MODEL, '--cases' => 'b2-7', '--prompt-version' => 'coach-2'];
        Http::fakeSequence()->push(['error' => 'synthetic'], 429);
        $this->assertSame(0, Artisan::call('learning:evaluate', $args + ['--preview' => true]));
        $preview = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        Http::assertNothingSent();
        $live = $args + ['--live' => true, '--run-id' => 'synthetic-bound', '--record' => $path];
        try {
            $this->assertSame(2, Artisan::call('learning:evaluate', $live));
            $this->assertSame(2, Artisan::call('learning:evaluate', array_merge($live, ['--model' => 'gpt-5.4-2026-03-05', '--max-cents' => 100])));
            $this->assertSame(2, Artisan::call('learning:evaluate', array_merge($live, ['--cases' => null, '--max-cents' => 100])));
            $this->assertSame(2, Artisan::call('learning:evaluate', array_merge($live, ['--cases' => null, '--limit' => 48, '--max-cents' => 1])));
            Http::assertNothingSent();
            $this->assertFileDoesNotExist($path);
            $this->assertSame(2, Artisan::call('learning:evaluate', $live + ['--max-cents' => $preview['max_cents']]));
            Http::assertSentCount(1);
            $row = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $this->assertNull($row['feedback']);
            $this->assertSame('http_error', $row['measurement']['state']);
            $this->assertSame($preview['reservation_nusd'], $row['measurement']['estimate_nusd']);
            $this->assertSame($preview['corpus_sha256'], $row['corpus_sha256']);
            $this->assertNull($row['measurement']['usage_nusd']);
            $this->assertNull($row['measurement']['invoice_nusd']);
            $this->assertSame($row['prompt_version'], 'coach-2');
            $this->travel(2)->minutes();
            $this->assertSame(2, Artisan::call('learning:evaluate', array_merge($live, ['--record' => $path.'.repeat', '--max-cents' => 100])));
            Http::assertSentCount(1);
        } finally {
            foreach ([$path, $path.'.repeat'] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    public function test_successful_synthetic_arm_has_attributable_usage_and_comparable_versions(): void
    {
        $args = ['--model' => self::MODEL, '--cases' => 'a1-3', '--max-cents' => 100, '--live' => true];
        $fake = $this->feedback();
        $fake['issues'] = [];
        Http::fake(fn ($request) => $this->response(isset($request['text']['format']['schema']['properties']['decision'])
            ? ['decision' => 'correct', 'clarification' => null] + $fake : $fake));
        $instructions = [];
        foreach (['coach-2', 'coach-3', 'coach-4'] as $version) {
            $path = app()->bootstrapPath('cache/testing-arm-'.bin2hex(random_bytes(8)));
            try {
                Artisan::call('learning:evaluate', $args + ['--prompt-version' => $version, '--run-id' => $version, '--record' => $path]);
                $row = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame($version, $row['feedback']['rubric']);
                $this->assertSame(723000, $row['measurement']['usage_nusd']);
                $this->assertNull($row['measurement']['invoice_nusd']);
                $this->assertSame('completed', $row['measurement']['state']);
                $instructions[] = Http::recorded()->last()[0]['instructions'];
                $schema = Http::recorded()->last()[0]['text']['format']['schema'];
                $categories = $schema['properties']['issues']['items']['properties']['category']['enum'];
                $this->assertSame($version === 'coach-4', in_array('say_tell', $categories, true));
                $this->assertSame(0, Artisan::call('learning:usage', ['--calls' => true, '--evaluation' => $version]));
                $ledger = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
                $this->assertCount(1, $ledger);
                $this->assertSame($row['measurement']['id'], $ledger[0]['id']);
            } finally {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
        $this->assertCount(3, array_unique($instructions));
        $this->assertStringNotContainsString('Maya and Leo', $instructions[1]);
        $this->assertStringContainsString('Maya and Leo', $instructions[2]);
        Http::assertSentCount(3);
    }

    public function test_three_arm_study_uses_identical_blind_inputs_and_cannot_replay(): void
    {
        $directory = app()->bootstrapPath('cache/testing-study-'.bin2hex(random_bytes(8)));
        mkdir($directory, 0700);
        $inputs = [];
        $feedback = ['decision' => 'correct', 'clarification' => null] + $this->feedback();
        $feedback['issues'] = [];
        Http::fake(function ($request) use (&$inputs, $feedback) {
            $data = json_decode($request['input'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertEqualsCanonicalizing(['response', 'task', 'skill', 'practice_level', 'transfer'], array_keys($data));
            $inputs[$request['model']][] = [$request['input'], $request['instructions'], $request['text']];

            return $this->response($feedback, $request['model']);
        });
        $args = ['directory' => $directory, '--max-cents' => 200];
        try {
            $this->assertSame(0, Artisan::call('learning:compare-reliability', $args), Artisan::output());
            $this->assertSame($inputs[self::MODEL], $inputs['gpt-5.4-2026-03-05']);
            $this->assertCount(16, $inputs[self::MODEL]);
            foreach (['fixture', 'mini', 'full'] as $arm) {
                $this->assertCount(16, file("$directory/$arm.jsonl"));
            }
            $this->assertSame(self::MODEL, config('learning.ai.model'));
            $this->assertSame(0, Artisan::call('learning:usage', ['--calls' => true, '--evaluation' => 'reliability-v1-full']));
            $this->assertCount(16, json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR));
            $this->assertSame(2, Artisan::call('learning:compare-reliability', $args));
            Http::assertSentCount(32);
        } finally {
            foreach (glob($directory.'/*') as $output) {
                unlink($output);
            }
            rmdir($directory);
        }
    }

    public function test_normal_coaching_entry_uses_only_consented_text_and_meters_a_single_call(): void
    {
        Http::fake(fn () => $this->response($this->feedback()));
        $body = $this->attempt();
        $sample = $this->postJson('/api/v1/attempts', $body)->assertOk()->assertJsonPath('feedback.provider', self::MODEL)
            ->assertJsonPath('feedback.corrected_text', 'Yesterday I walked home.')->assertJsonPath('feedback.issues.0.explanation', 'Yesterday places the walk in the past.')->json();
        $this->postJson('/api/v1/attempts', $body)->assertJsonPath('id', $sample['id']);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $r) {
            $this->assertSame('https://api.openai.com/v1/responses', $r->url());
            $this->assertFalse($r['store']);
            $this->assertTrue($r['text']['format']['strict']);
            $this->assertArrayNotHasKey('tools', $r->data());
            $this->assertStringNotContainsString($this->owner->email, $r->body());
            $this->assertStringNotContainsString($this->owner->id, $r->body());
            $this->assertSame('Yesterday I walk home.', json_decode($r['input'], true)['response']);

            return true;
        });
        $charge = AiMeter::connection()->table('ai_calls')->where('account_tag', AiMeter::tag($this->owner->id))->sole();
        $this->assertSame(723000, (int) $charge->usage_nusd);
        $this->assertNull($charge->invoice_nusd);
        $this->assertSame('resp_synthetic', $charge->provider_response_id);
        $this->assertSame('completed', $charge->state);
    }

    public function test_retry_and_transfer_coach_only_the_new_sample_with_the_original_focus(): void
    {
        $output = $this->feedback();
        $output['issues'] = [];
        Http::fake(fn () => $this->response($output));
        $first = $this->postJson('/api/v1/attempts', $this->attempt())->assertOk()->json();
        foreach (['retry', 'transfer'] as $phase) {
            $body = array_replace($this->attempt(), ['answer' => 'I visited a different shop.', 'phase' => $phase, 'parent_id' => $first['id']]);
            $this->postJson('/api/v1/attempts', $body)->assertOk()->assertJsonPath('state', 'completed');
            $input = json_decode(Http::recorded()->last()[0]['input'], true);
            $this->assertSame($phase, $input['phase']);
            $this->assertSame('learner-entered', $input['response_source']);
            $this->assertSame($first['feedback']['retry_prompt'], $input['practice_focus']);
            $this->assertSame($body['answer'], $input['response']);
            $this->assertStringNotContainsString('Yesterday I walk home.', json_encode($input));
        }
    }

    public function test_invalid_paid_output_and_transport_uncertainty_never_create_mock_feedback(): void
    {
        $bad = $this->feedback();
        $bad['issues'][0]['excerpt'] = 'words absent from the response';
        Http::fakeSequence()->push(['status' => 'completed', 'model' => self::MODEL, 'usage' => ['input_tokens' => 100, 'output_tokens' => 50], 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($bad)]]]]])->push([], 503);
        $body = $this->attempt();
        $id = $this->postJson('/api/v1/attempts', $body)->assertJsonPath('state', 'failed')->assertJsonPath('feedback', null)->json('id');
        $this->postJson("/api/v1/attempts/$id/recover")->assertJsonPath('state', 'failed');
        $rows = AiMeter::connection()->table('ai_calls')->where('account_tag', AiMeter::tag($this->owner->id))->orderBy('id')->get();
        $this->assertSame('invalid', $rows[0]->state);
        $this->assertGreaterThan(0, $rows[0]->usage_nusd);
        $this->assertNull($rows[1]->usage_nusd);
        $this->assertGreaterThan(0, $rows[1]->estimate_nusd);
    }

    public function test_refusals_incomplete_responses_and_invalid_json_stay_out_of_learning_history(): void
    {
        $valid = ['type' => 'output_text', 'text' => json_encode($this->feedback())];
        $responses = Http::fakeSequence();
        foreach ([['completed', ['type' => 'refusal']], ['incomplete', $valid], ['completed', ['type' => 'output_text', 'text' => '{']], ['completed', ['type' => 'output_text', 'text' => 'null']]] as [$state, $part]) {
            $responses->push(['model' => self::MODEL, 'status' => $state, 'output' => [['type' => 'message', 'content' => [$part]]]]);
            $this->postJson('/api/v1/attempts', $this->attempt())->assertOk()->assertJsonPath('state', 'failed')->assertJsonPath('feedback', null);
        }
        $rows = AiMeter::connection()->table('ai_calls')->where('account_tag', AiMeter::tag($this->owner->id))->get();
        $this->assertCount(4, $rows);
        $this->assertTrue($rows->every(fn ($row) => $row->usage_nusd === null && $row->estimate_nusd > 0 && $row->state === 'invalid'));
    }

    public function test_switch_consent_and_budget_each_prevent_transmission(): void
    {
        Http::fake();
        config(['app.debug' => true]);
        $this->postJson('/api/v1/attempts', $this->attempt())->assertJsonPath('state', 'failed');
        config(['app.debug' => false, 'learning.ai.approved' => false]);
        $this->postJson('/api/v1/attempts', $this->attempt())->assertJsonPath('state', 'failed');
        config(['learning.ai.approved' => true, 'learning.ai.total_cents' => 1, 'learning.ai.model' => 'gpt-5.4-2026-03-05']);
        $this->postJson('/api/v1/attempts', $this->attempt())->assertJsonPath('state', 'failed');
        config(['learning.ai.total_cents' => 100]);
        $this->owner->forceFill(['profile' => ['adult' => true, 'ai' => true]])->save();
        $this->postJson('/api/v1/attempts', $this->attempt())->assertJsonPath('state', 'failed');
        Http::assertNothingSent();
        $this->assertSame(0, AiMeter::connection()->table('ai_calls')->where('account_tag', AiMeter::tag($this->owner->id))->count());
    }

    public function test_existing_fixture_learner_gets_a_fresh_live_baseline_and_keeps_prior_history(): void
    {
        Http::fake();
        config(['learning.provider' => 'fixture']);
        $fixture = $this->postJson('/api/v1/assessments')->assertOk()->json();
        $url = '/api/v1/assessments/'.$fixture['id'];
        foreach ([2, 3] as $level) {
            $item = Bank::item('diagnostic', 'writing', $level);
            $this->postJson("$url/attempts", ['item' => $item['id'], 'skill' => 'writing', 'answer' => $item['anchor']])->assertOk();
        }
        $this->postJson("$url/finish")->assertJsonPath('results.writing.range', ['B1', 'B2']);
        config(['learning.provider' => 'openai']);
        $this->postJson('/api/v1/assessments', ['after' => $fixture['id']])->assertConflict();
        $this->postJson('/api/v1/assessments', ['followup' => true])->assertConflict();
        $live = $this->postJson('/api/v1/assessments')->assertOk()->assertJsonPath('next.writing.id', 'personal-2.diagnostic.writing.B1')->json();
        $this->assertNotSame($fixture['id'], $live['id']);
        $this->postJson('/api/v1/assessments')->assertJsonPath('id', $live['id']);
        $this->getJson('/api/v1/me/history')->assertJsonPath('assessments.0.learning_provider', 'fixture')->assertJsonPath('assessments.0.results.writing.range', ['B1', 'B2']);
        $this->getJson($url)->assertJsonPath('bank_edition', Bank::VERSION);
        // Without external consent the authored practice plan still uses the current edition's independent evidence.
        $this->owner->forceFill(['profile' => ['adult' => true, 'ai' => true, 'target' => 'C2']])->save();
        $plan = $this->getJson('/api/v1/daily-plans/today')->assertOk()->json();
        $this->assertSame('B1', collect($plan['tasks'])->firstWhere('skill', 'writing')['level']);
        Http::assertNothingSent();
    }

    public function test_assessment_records_quoted_evidence_only_on_independent_items(): void
    {
        $observations = [
            'B1' => ['start earlier', 'Gives a reason to change the starting time.'],
            'B2' => ['print reaches people offline', 'Compares access and speed before recommending print.'],
        ];
        Http::fake(function (Request $request) use ($observations) {
            $task = json_decode($request['input'], true)['task'];
            [$quote, $observation] = $observations[$task['level']];

            return $this->response(['decision' => 'supported', 'excerpt' => $quote, 'observation' => $observation]);
        });
        $run = $this->postJson('/api/v1/assessments')->assertOk()->json();
        $url = '/api/v1/assessments/'.$run['id'];
        foreach ([2 => 'Could we start earlier so bus riders can stay?', 3 => 'An online update is quick, but print reaches people offline. I recommend the paper newsletter.'] as $index => $answer) {
            $body = ['item' => Bank::item('diagnostic', 'writing', $index, Bank::PERSONAL)['id'], 'skill' => 'writing', 'answer' => $answer];
            $this->postJson("$url/attempts", $body)->assertOk();
            $this->postJson("$url/attempts", $body)->assertOk();
        }
        $this->postJson("$url/finish")->assertJsonPath('results.writing.range', ['B1', 'B2'])->assertJsonPath('results.writing.provider', self::MODEL)
            ->assertJsonPath('results.writing.observations.0.excerpt', 'start earlier')->assertJsonPath('results.speaking.range', null);
        Http::assertSentCount(2);
    }

    public function test_durable_worker_honours_provider_identity_after_a_config_change(): void
    {
        config(['queue.default' => 'database']);
        Http::fake(fn () => $this->response($this->feedback()));
        $body = $this->attempt();
        $id = $this->postJson('/api/v1/attempts', $body)->assertJsonPath('state', 'queued')->json('id');
        config(['learning.provider' => 'fixture']);
        $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();
        $this->getJson("/api/v1/attempts/$id")->assertJsonPath('state', 'failed')->assertJsonPath('feedback', null);
        Http::assertNothingSent();
        config(['learning.provider' => 'openai']);
        $this->postJson("/api/v1/attempts/$id/recover")->assertJsonPath('state', 'queued');
        $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();
        $this->getJson("/api/v1/attempts/$id")->assertJsonPath('state', 'completed')->assertJsonPath('feedback.provider', self::MODEL);
        Http::assertSentCount(1);
    }

    public function test_rejected_assessment_rolls_back_evidence_and_retains_the_provider_charge(): void
    {
        Http::fake(fn () => $this->response(['decision' => 'supported', 'excerpt' => 'absent evidence', 'observation' => 'A comparison.']));
        $run = $this->postJson('/api/v1/assessments')->assertOk()->json();
        $url = '/api/v1/assessments/'.$run['id'];
        $task = $run['next']['writing']['id'];
        $this->postJson("$url/attempts", ['item' => $task, 'skill' => 'writing', 'answer' => 'I prefer the later train.'])->assertStatus(503);
        $this->getJson($url)->assertJsonPath('next.writing.id', $task);
        $this->postJson("$url/finish")->assertJsonPath('results.writing.range', null)->assertJsonCount(0, 'results.writing.observations');
        $call = AiMeter::connection()->table('ai_calls')->where('account_tag', AiMeter::tag($this->owner->id))->sole();
        $this->assertSame('invalid', $call->state);
        $this->assertSame(723000, (int) $call->usage_nusd);
        // PostgreSQL exposes the committed ledger to the reporting connection while the domain transaction is open.
        if (AiMeter::connection()->getDriverName() === 'pgsql') {
            $this->assertSame(0, Artisan::call('learning:usage', ['--calls' => true]));
            $row = collect(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR))->firstWhere('id', $call->id);
            $this->assertSame('resp_synthetic', $row['provider_response_id']);
            $this->assertArrayNotHasKey('account_tag', $row);
            $this->assertSame(0, Artisan::call('learning:reconcile', ['call' => $call->id, 'nanodollars' => '710000']));
            $this->assertSame(1, Artisan::call('learning:reconcile', ['call' => $call->id, 'nanodollars' => '0']));
            $this->assertSame(0, Artisan::call('learning:usage', ['--operations' => true]));
            $stats = collect(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['ai_by_model'])->where('purpose', 'assess')->firstWhere('state', 'invalid');
            $this->assertSame(710000, (int) $stats['invoiced_nusd']);
        }
    }

    public function test_generated_daily_activities_keep_keys_private_and_grade_saved_content_on_retry(): void
    {
        $this->travelTo(Carbon::parse('2026-01-07T18:00:00Z'));
        $writing = ['prompt' => 'Write a short note about a trip yesterday.', 'transfer' => 'Write about a visit last week.'];
        $speaking = ['prompt' => 'Tell a friend how you travelled home.', 'transfer' => 'Tell a colleague about a holiday journey.'];
        $first = ['passage' => 'The train leaves at noon.', 'question' => 'When does the train leave?', 'options' => ['Noon', 'Dawn', 'Dusk'], 'answer' => 'Noon'];
        $next = ['passage' => 'The bus leaves at dawn.', 'question' => 'When does the bus leave?', 'options' => ['Dusk', 'Dawn', 'Noon'], 'answer' => 'Dawn'];
        $pair = ['initial' => $first, 'transfer' => $next];
        $reading = $pair;
        $reading['initial']['passage'] = 'The library opens at noon.';
        $reading['initial']['question'] = 'When does the library open?';
        $reading['transfer']['passage'] = 'The market opens at dawn.';
        $reading['transfer']['question'] = 'When does the market open?';
        $day = ['writing' => $writing, 'speaking' => $speaking, 'reading' => $reading, 'listening' => $pair];
        Http::fake(fn (Request $r) => $this->response($r['text']['format']['name'] === 'lessons' ? $day : $this->feedback()));
        $plan = $this->getJson('/api/v1/daily-plans/today')->assertOk()->json();
        $workshop = collect($plan['tasks'])->firstWhere('skill', 'speaking');
        $this->assertStringContainsString('three words:', $workshop['prompt']);
        $this->assertNotSame($workshop['prompt'], $workshop['transfer']);
        $task = collect($plan['tasks'])->firstWhere('skill', 'listening');
        $this->assertSame($first['passage'], $task['caption']);
        $this->assertArrayNotHasKey('answer', $task);
        $this->assertArrayNotHasKey('answer', $task['transfer_item']);
        $this->getJson('/api/v1/daily-plans/today')->assertJsonPath('id', $plan['id']);
        $body = ['request_id' => (string) Str::uuid(), 'phase' => 'initial', 'plan_id' => $plan['id'], 'task' => $task['id'], 'answer' => 'Noon'];
        $sample = $this->postJson('/api/v1/attempts', $body)->assertOk()->assertJsonPath('feedback.provider', 'keyed-1')->json();
        $this->postJson('/api/v1/attempts', array_replace($body, ['request_id' => (string) Str::uuid(), 'phase' => 'transfer', 'parent_id' => $sample['id'], 'answer' => 'Dawn']))->assertJsonPath('feedback.strengths.0', 'Your choice matches the passage.');
        $read = collect($plan['tasks'])->firstWhere('skill', 'reading');
        $this->postJson('/api/v1/attempts', array_replace($body, ['request_id' => (string) Str::uuid(), 'task' => $read['id']]))->assertJsonPath('feedback.provider', 'keyed-1');
        $speech = ['version' => 'local-speech-2', 'engine' => 'apple-analyzer', 'transcript' => 'Yesterday I walk home.', 'duration' => 4,
            'speakingSeconds' => 2.5, 'wordCount' => 4, 'wpm' => 60, 'pauseDurations' => [0.5], 'longestPause' => 0.5, 'fillers' => [], 'repetitions' => [],
            'segments' => [['text' => 'Yesterday', 'start' => 0.25, 'end' => 1.0, 'confidence' => 0.7]]];
        foreach (['speaking', 'writing'] as $skill) {
            $activity = collect($plan['tasks'])->firstWhere('skill', $skill);
            $submission = ['request_id' => (string) Str::uuid(), 'task' => $activity['id'], 'plan_id' => $plan['id'], 'phase' => 'initial']
                + ($skill === 'speaking' ? ['speech' => $speech] : ['answer' => $speech['transcript']]);
            $this->postJson('/api/v1/attempts', $submission)->assertOk()->assertJsonPath('feedback.provider', self::MODEL)->assertJsonPath('feedback.corrected_text', 'Yesterday I walked home.');
        }
        Http::assertSentCount(3);
        Http::assertSent(function (Request $request) {
            $input = json_decode($request['input'], true);
            if (($input['skill'] ?? null) !== 'speaking') {
                return false;
            }
            $this->assertSame('Yesterday I walk home.', $input['response']);
            $this->assertSame('on-device recognition', $input['response_source']);
            $this->assertEqualsCanonicalizing(['duration', 'speakingSeconds', 'pauseDurations', 'longestPause', 'wpm'], array_keys($input['timing']));
            foreach (['audio', 'segments', 'confidence', 'recording_id', 'apple-analyzer'] as $excluded) {
                $this->assertStringNotContainsString($excluded, $request['input']);
            }

            return true;
        });
        $finished = $this->getJson('/api/v1/daily-plans/today')->assertOk()->json('tasks');
        $this->assertCount(4, array_filter($finished, fn ($task) => $task['done']));
        $this->travel(1)->days();
        $this->getJson('/api/v1/daily-plans/today')->assertStatus(503);
        Http::assertSent(fn (Request $r) => in_array('the train leaves at noon.', json_decode($r['input'], true)['recent_activities']['listening'] ?? [], true));
        $this->travelBack();
        Sanctum::actingAs(User::create(['email' => 'other@example.test', 'password' => 'synthetic-password']));
        $this->getJson('/api/v1/practice/'.$task['id'])->assertNotFound();
    }
}
