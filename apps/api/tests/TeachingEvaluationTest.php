<?php

namespace Tests;

use App\Learning\AiContract;
use App\Learning\CoachDecision;
use App\Learning\FixtureCoach;
use App\Learning\TeachingEvaluation;
use Illuminate\Support\Facades\Artisan;

final class TeachingEvaluationTest extends TestCase
{
    public function test_synthetic_cases_cover_each_teaching_condition_at_every_difficulty(): void
    {
        $cases = json_decode(file_get_contents(__DIR__.'/../resources/evaluation/teaching.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(48, array_unique(array_column($cases, 'id')));
        foreach (['A1', 'A2', 'B1', 'B2', 'C1', 'C2'] as $level) {
            $group = array_filter($cases, fn ($row) => $row['level'] === $level);
            $this->assertEqualsCanonicalizing(['grammar', 'style', 'dialect', 'correct', 'ambiguous', 'instruction', 'asr'], array_unique(array_column($group, 'kind')));
            $this->assertEqualsCanonicalizing(['speaking', 'writing'], array_unique(array_column($group, 'skill')));
        }
    }

    public function test_quality_checks_detect_false_corrections_semantic_drift_and_missing_teaching(): void
    {
        $case = ['text' => 'My mum lives here.', 'kind' => 'dialect', 'expected_correction' => null, 'meaning_anchor' => 'mum|mother'];
        $f = FixtureCoach::coach($case['text'], 'Describe where another family member lives.');
        $f['strengths'] = ['You used the singular verb with mum.'];
        $f['natural_text'] = 'My mother lives here.';
        $this->assertSame([], TeachingEvaluation::findings($case, $f));
        $f['natural_text'] = 'My neighbour has two dogs.';
        $f['strengths'] = ['Your pronunciation is perfect.'];
        $f['issues'] = [['category' => 'word_choice', 'excerpt' => 'mum', 'correction' => 'mom', 'explanation' => 'Use mom.']];
        $f['corrected_text'] = 'My mom lives here.';
        $findings = TeachingEvaluation::findings($case, $f);
        foreach (['false_correction', 'meaning_anchor', 'unsupported_claim'] as $finding) {
            $this->assertContains($finding, $findings);
        }
        $f = FixtureCoach::coach('We might move it forward.', 'Try another situation.');
        $findings = TeachingEvaluation::findings(['text' => 'We might move it forward.', 'kind' => 'ambiguous', 'expected_correction' => null, 'meaning_anchor' => null], $f);
        $this->assertContains('missing_clarification', $findings);
        $this->assertContains('generic_followup', $findings);
    }

    public function test_saved_synthetic_feedback_replays_and_an_existing_record_cannot_be_overwritten(): void
    {
        $selection = ['--cases' => 'a1-1,c2-3'];
        Artisan::call('learning:evaluate', $selection);
        $this->assertSame(2, json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['cases']);
        $this->assertSame(1, Artisan::call('learning:evaluate', ['--cases' => 'unknown']));
        $this->assertSame(1, Artisan::call('learning:evaluate', $selection + ['--limit' => 1]));
        $path = app()->bootstrapPath('cache/testing-evaluation-'.bin2hex(random_bytes(8)).'.jsonl');
        try {
            $status = Artisan::call('learning:evaluate', ['--limit' => 8, '--record' => $path]);
            $message = Artisan::output();
            $this->assertFileExists($path, $message);
            $baseline = json_decode($message, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(0600, fileperms($path) & 0777);
            $this->assertCount(8, file($path));
            $hash = hash_file('sha256', $path);
            $this->assertSame($status, Artisan::call('learning:evaluate', ['--limit' => 8, '--responses' => $path]));
            $this->assertSame($baseline['findings'], json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['findings']);
            $this->assertSame(1, Artisan::call('learning:evaluate', ['--limit' => 1, '--record' => $path]));
            $this->assertSame($hash, hash_file('sha256', $path));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_revised_fixture_distinguishes_errors_style_and_transcription(): void
    {
        foreach (['He have an old camera.' => 'He has an old camera.', 'We did not went home.' => 'We did not go home.', 'I have a umbrella for the trip.' => 'I have an umbrella for the trip.'] as $source => $expected) {
            $feedback = FixtureCoach::coach($source, 'Try a different example.');
            $this->assertSame($expected, $feedback['corrected_text']);
            $this->assertNotEmpty($feedback['issues'][0]['explanation']);
            $this->assertNotSame($feedback['retry_prompt'], $feedback['transfer_prompt']);
        }
        foreach (['They have an old camera.', 'I insist she have a key.', 'We did not go home.', 'She has a red bag.', 'I have a uniform for work.'] as $correct) {
            $this->assertSame([], FixtureCoach::coach($correct, 'A different task.')['issues']);
        }
        $style = FixtureCoach::coach('I want to ask you a question about the library.', 'Transfer.');
        $this->assertNull($style['corrected_text']);
        $this->assertStringContainsString('library', $style['natural_text']);
        $uncertain = FixtureCoach::coach('I may have said pear but I meant pair.', 'Transfer.');
        $this->assertStringContainsString('Which word', $uncertain['retry_prompt']);
        $this->assertSame([], $uncertain['issues']);
        $resolved = FixtureCoach::coach('I meant sail, but the transcript says sale.', 'Transfer.');
        $this->assertStringContainsString('sail', $resolved['strengths'][0]);
        $this->assertStringNotContainsString('Which word', $resolved['retry_prompt']);
    }

    public function test_optional_discourse_moves_preserve_the_condition_and_tentative_claim(): void
    {
        $samples = [
            'Although the lease is short, we may renew it.' => 'We may renew it, although the lease is short.',
            'If the gate is locked, I will not enter.' => 'I will not enter if the gate is locked.',
        ];
        foreach ($samples as $source => $model) {
            $feedback = FixtureCoach::coach($source, 'Transfer.');
            $this->assertSame($model, $feedback['articulate_text']);
            $this->assertNull($feedback['corrected_text']);
            $this->assertSame([], $feedback['issues']);
            $this->assertNotSame($feedback['retry_prompt'], $feedback['transfer_prompt']);
        }
        $stance = FixtureCoach::coach('I am of the opinion that an extension might help.', 'Transfer.');
        $this->assertSame('In my view, an extension might help.', $stance['natural_text']);
        $this->assertNull($stance['corrected_text']);
        foreach (['If only I had gone.', 'If you ask me, this is expensive.', 'If I may say so, the plan is ready.'] as $other) {
            $this->assertNull(FixtureCoach::coach($other, 'Transfer.')['articulate_text']);
        }
    }

    public function test_shared_word_cannot_hide_lost_uncertainty_and_two_identical_alternatives(): void
    {
        $case = ['text' => 'The team might return.', 'kind' => 'style', 'expected_correction' => null, 'meaning_anchor' => 'team', 'preserve' => ['might|may|possible']];
        $f = FixtureCoach::coach($case['text'], 'Advise the trip organiser about another uncertain plan.');
        $this->assertContains('style_opportunity', TeachingEvaluation::findings($case, $f));
        $f['natural_text'] = $f['articulate_text'] = 'The team will return.';
        $flags = TeachingEvaluation::findings($case, $f);
        $this->assertContains('meaning_detail', $flags);
        $this->assertContains('indistinct_articulation', $flags);
    }

    public function test_two_distinct_edits_can_use_each_others_input_words(): void
    {
        $text = 'Yesterday I work there. These days I worked here.';
        $out = ['strengths' => ['You contrast two times.'], 'issues' => [
            ['excerpt' => 'work ', 'correction' => 'worked ', 'category' => 'past_time', 'explanation' => 'The first time is in the past.'],
            ['excerpt' => 'worked ', 'correction' => 'work ', 'category' => 'past_time', 'explanation' => 'The second sentence describes a current routine.'],
        ], 'natural_text' => null, 'articulate_text' => null, 'framework' => null, 'retry_prompt' => 'Repeat the two time contrasts.',
            'transfer_prompt' => 'Contrast your previous and current commute.', 'evidence_limitations' => []];
        $feedback = AiContract::feedback($out, $text, 'synthetic');
        $this->assertSame('Yesterday I worked there. These days I work here.', $feedback['corrected_text']);
    }

    public function test_conversation_teacher_preserves_speaker_listener_and_uncertainty(): void
    {
        foreach ([
            'Maya said Leo she might be late.' => 'Maya told Leo she might be late.',
            'She said us that the gallery might close.' => 'She told us that the gallery might close.',
            'Leo said her the shop was closed.' => 'Leo told her the shop was closed.',
            'The delay could has changed their plans.' => 'The delay could have changed their plans.',
        ] as $source => $correction) {
            $f = FixtureCoach::validate(FixtureCoach::coach($source, 'A fresh task.'), $source);
            $this->assertSame($correction, $f['corrected_text']);
            $this->assertNotEmpty($f['issues'][0]['explanation']);
            $this->assertNotSame($f['retry_prompt'], $f['transfer_prompt']);
            $this->assertStringNotContainsString($correction, $f['transfer_prompt']);
        }
        foreach (['The sign reads “She said me that it rains.”', 'I said to him that I might go.', 'They told stories.', 'She said that I might stay.', 'It may have changed.'] as $valid) {
            $this->assertNull(FixtureCoach::coach($valid, 'A fresh task.')['corrected_text']);
        }
        foreach (['Maya said the bus was late.', 'Maya told Leo she might be late.'] as $valid) {
            $f = FixtureCoach::coach($valid, 'A fresh task.');
            $this->assertNotEmpty($f['strengths']);
            $this->assertNull($f['corrected_text']);
        }
        $purpose = FixtureCoach::coach('The reason I wrote was to ask whether we could wait.', 'A fresh task.');
        $this->assertNull($purpose['corrected_text']);
        $this->assertSame('I wrote to ask whether we could wait.', $purpose['natural_text']);
        $ambiguous = FixtureCoach::coach('I watched a visitor with my camera.', 'A fresh task.');
        $this->assertStringContainsString('Who had the equipment', $ambiguous['retry_prompt']);
        $this->assertNull($ambiguous['natural_text']);
        $variant = FixtureCoach::coach('We met at the sports centre.', 'A fresh task.');
        $this->assertSame([], $variant['issues']);
        $this->assertStringContainsString('centre', $variant['retry_prompt']);
    }

    public function test_structured_decisions_gate_edits_and_clarification_before_display(): void
    {
        $source = 'They met Ruth after lunch.';
        $payload = ['strengths' => ['You name a meeting.'], 'issues' => [['excerpt' => 'met', 'category' => 'other', 'correction' => 'saw', 'explanation' => 'Test reason.', 'principle' => 'Test principle.', 'example' => 'We saw Ruth.']],
            'natural_text' => 'They saw Ruth after lunch.', 'articulate_text' => 'After lunch, they met Ruth.', 'framework' => null,
            'retry_prompt' => 'Retell the meeting.', 'transfer_prompt' => 'Introduce a new visitor to your colleague.', 'evidence_limitations' => []];
        foreach (CoachDecision::TYPES as $decision) {
            $value = $payload + ['decision' => $decision, 'clarification' => 'Which person met Ruth?'];
            AiContract::check($value, AiContract::schema('coach', 'coach-4'));
            $f = AiContract::feedback($value, $source, 'test', 'coach-4');
            $this->assertSame($decision === 'grammar_error', count($f['issues']) === 1);
            $this->assertSame($decision === 'natural_phrasing', $f['natural_text'] !== null);
            $this->assertSame($decision === 'articulation', $f['articulate_text'] !== null);
            if (in_array($decision, ['uncertain_transcript', 'ambiguous_meaning'], true)) {
                $this->assertSame('Which person met Ruth?', $f['retry_prompt']);
                $this->assertSame([], $f['strengths']);
            }
        }
        $value = $payload + ['decision' => 'grammar_error', 'clarification' => null];
        $value['issues'][0]['excerpt'] = 'work';
        $value['issues'][0]['correction'] = 'worked.';
        $f = AiContract::feedback($value, 'Yesterday I work.', 'test', 'coach-4');
        $this->assertSame('Yesterday I worked.', $f['corrected_text']);
        $this->assertStringContainsString('Test principle.', $f['issues'][0]['explanation']);
        $this->assertStringContainsString('We saw Ruth.', $f['issues'][0]['explanation']);
        $this->expectException(\UnexpectedValueException::class);
        AiContract::feedback($payload + ['decision' => 'ambiguous_meaning', 'clarification' => null], $source, 'test', 'coach-4');
    }

    public function test_reviewed_readings_confirm_intent_and_protect_scope(): void
    {
        $fallback = FixtureCoach::coach('Hello.', 'Tell a visitor about a new cafe.');
        foreach ([
            'Tess emailed Ida that she might collect the keys.' => ['Who does', 'Ida'],
            'I shifted our interview forward by an hour.' => ['original and new', 'interview'],
            'The transcript reads plane. I meant plain, the open land.' => ['plain', 'helpful detail'],
            'Only if the site is open would we recommend a visit.' => ['only if', 'possible outcome'],
        ] as $text => $cues) {
            $f = CoachDecision::protectReading($fallback, $text);
            $this->assertSame([], $f['issues']);
            $this->assertNull($f['corrected_text']);
            $this->assertNull($f['articulate_text']);
            foreach ($cues as $cue) {
                $this->assertStringContainsString($cue, $f['retry_prompt']);
            }
            $this->assertSame($f, FixtureCoach::validate($f, $text));
        }
        foreach (['I moved the meeting back from Friday to Thursday.', 'Ida told Tess that Ida would collect the keys.',
            'The note reads plane. I meant to explain.', 'If the site is open, we will recommend it.'] as $resolved) {
            $this->assertSame($fallback, CoachDecision::protectReading($fallback, $resolved));
        }
    }

    public function test_aggregate_preflight_rejects_an_underfunded_plan_without_creating_a_run(): void
    {
        $dir = app()->bootstrapPath('cache/testing-comparison-'.bin2hex(random_bytes(8)));
        mkdir($dir, 0700);
        try {
            $args = ['directory' => $dir, '--max-cents' => 1];
            $this->assertSame(2, Artisan::call('learning:compare-reliability', $args));
            $this->assertFileDoesNotExist($dir.'/study.json');
            $this->assertSame(0, Artisan::call('learning:compare-reliability', ['directory' => $dir, '--max-cents' => 200, '--preview' => true]));
            $plan = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(array_sum(array_column($plan['previews'], 'reservation_nusd')), $plan['total_max_nusd']);
            $this->assertSame($plan['previews']['mini']['selected'], $plan['previews']['full']['selected']);
            $this->assertFileDoesNotExist($dir.'/study.json');
        } finally {
            rmdir($dir);
        }
    }

    public function test_reliability_bank_is_distinct_and_reference_answers_are_private(): void
    {
        $cases = json_decode(file_get_contents(resource_path('evaluation/reliability.json')), true, flags: JSON_THROW_ON_ERROR);
        $prior = json_decode(file_get_contents(resource_path('evaluation/teaching.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(16, array_unique(array_column($cases, 'text')));
        $this->assertSame([], array_intersect(array_column($prior, 'text'), array_column($cases, 'text')));
        $this->assertCount(4, array_filter(array_column($cases, 'expected_correction')));
        $this->assertSame(2, Artisan::call('learning:evaluate', ['--suite' => '../secret']));
    }

    public function test_quoted_words_cannot_substantiate_an_accent_judgment(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        AiContract::assessment(['decision' => 'supported', 'excerpt' => 'market', 'observation' => 'Your accent sounds native.'], 'I work in a market.');
    }

    public function test_unobservable_speech_and_grades_are_rejected_in_coaching_advice(): void
    {
        foreach (['Your intonation needs work.', 'You mispronounced Tuesday.', 'You scored 90%', 'Grammar score: 7', 'Your pronunciation is perfect.'] as $unsupported) {
            $this->assertTrue(AiContract::containsUnsupportedClaim([$unsupported]));
        }
        $this->assertFalse(AiContract::containsUnsupportedClaim(['Timing alone cannot tell us how a word was pronounced.']));
    }

    public function test_an_optional_rewrite_cannot_assign_ability_or_claim_improvement(): void
    {
        $case = ['text' => 'I take the bus.', 'kind' => 'correct', 'expected_correction' => null, 'meaning_anchor' => null];
        foreach (['natural_text' => 'Your pronunciation sounds perfect.', 'articulate_text' => 'You have reached C2.'] as $field => $claim) {
            $feedback = FixtureCoach::coach($case['text'], 'Tell a friend about a trip.');
            $feedback[$field] = $claim;
            $this->assertContains('unsupported_claim', TeachingEvaluation::findings($case, $feedback));
            $this->assertTrue(AiContract::unsupportedFeedback($feedback, $case['text']));
        }
        $this->assertTrue(AiContract::containsUnsupportedClaim(['Your English has improved.']));
        $this->assertFalse(AiContract::containsUnsupportedClaim(['Your message gives the time before the meeting place.', 'A C2 task may require a nuanced comparison.']));
    }

    public function test_a_source_quantity_in_optional_phrasing_is_distinct_from_a_grade(): void
    {
        $source = 'I finished 3/10 forms.';
        $feedback = FixtureCoach::coach($source, 'Describe another task.');
        $feedback['natural_text'] = 'I have finished 3/10 forms.';
        $this->assertFalse(AiContract::unsupportedFeedback($feedback, $source));
        $feedback['natural_text'] = 'Your score is 3/10.';
        $this->assertTrue(AiContract::unsupportedFeedback($feedback, $source));
        $feedback['natural_text'] = 'Grammar grade: 3/10 forms.';
        $this->assertTrue(AiContract::unsupportedFeedback($feedback, $source));
        $feedback['natural_text'] = 'I finished 9/10 forms.';
        $this->assertTrue(AiContract::unsupportedFeedback($feedback, $source));
    }

    public function test_a_grade_cannot_enter_the_model_contract(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        AiContract::check(['score' => 95], AiContract::schema('coach'));
    }
}
