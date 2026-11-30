<?php

namespace Tests;

use App\Learning\AiContract;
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

    public function test_a_grade_cannot_enter_the_model_contract(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        AiContract::check(['score' => 95], AiContract::schema('coach'));
    }
}
