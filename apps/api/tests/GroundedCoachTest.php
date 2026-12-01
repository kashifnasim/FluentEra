<?php

namespace Tests;

use App\Learning\AiContract;
use App\Learning\FixtureProvider;
use App\Learning\GroundedCoach;
use App\Learning\LearningProvider;
use App\Learning\OpenAiProvider;
use App\Learning\TeachingLibrary;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use UnexpectedValueException;

class GroundedCoachTest extends TestCase
{
    public function test_each_reviewed_card_has_complete_original_practice_and_citations(): void
    {
        $cards = TeachingLibrary::cards();
        $this->assertCount(15, $cards);
        foreach ($cards as $id => $card) {
            $this->assertMatchesRegularExpression('/^[a-z]+(_[a-z]+)*$/D', $id);
            $this->assertContains($card['difficulty'], ['foundation', 'developing', 'stretch']);
            foreach (['title', 'logic', 'rule', 'common_mistake', 'alternative', 'limitations', 'incorrect', 'correct', 'retry', 'everyday', 'work', 'clarify', 'revisit'] as $key) {
                $this->assertNotEmpty(trim($card[$key]));
            }
            $this->assertNotSame($card['incorrect'], $card['correct']);
            $this->assertArrayHasKey('regional', $card);
            $this->assertArrayHasKey('lesson_id', $card);
            $this->assertNotEmpty($card['references']);
            foreach ($card['references'] as $url) {
                $this->assertContains(parse_url($url, PHP_URL_HOST), ['learnenglish.britishcouncil.org', 'dictionary.cambridge.org']);
                $this->assertSame('https', parse_url($url, PHP_URL_SCHEME));
            }
            $turn = GroundedCoach::turn('Please teach me about this.', ['requested_pattern' => $id]);
            $this->assertSame('requested_lesson', $turn['action']);
            $this->assertSame($id, $turn['lesson']['pattern']);
            $this->assertNull($turn['correction']);
            $this->assertNotSame($turn['lesson']['transfer'], TeachingLibrary::lesson($id, 'work')['transfer']);
        }
        $this->assertNotNull(TeachingLibrary::lesson('say_tell', 'work')['spaced_review_prompt']);
        $this->assertNull(TeachingLibrary::lesson('perfect_been', 'work')['spaced_review_prompt']);
        $this->assertSame('outside_library', GroundedCoach::turn('A question', ['requested_pattern' => 'unlisted'])['action']);
    }

    public static function evidenceCases(): array
    {
        return [
            ['They might not has finished before dawn.', 'possible_past', 'might not has', 'They might not have finished before dawn.'],
            ['He have been outside since the storm.', 'perfect_been', 'have been', 'He has been outside since the storm.'],
            ['We has been here for nearly an hour.', 'perfect_been', 'has been', 'We have been here for nearly an hour.'],
            ['We told him the alarm was broken.', 'say_tell', 'told him', null],
            ['I said him that we might leave.', 'possible_past', 'said him', null],
            ['I said him that we might leave.', 'say_tell', 'might leave', null],
            ['I said him that we might leave.', 'say_tell', 'not in this response', null],
            ['I said him that “the map is wrong” is the exercise.', 'say_tell', 'said him', null],
            ['I would have finished if they had waited.', 'possible_past', 'would have', null],
            ['They had been in charge for weeks.', 'perfect_been', 'had been', null],
            ['Please discuss about this later.', 'none', 'discuss about', null],
        ];
    }

    #[DataProvider('evidenceCases')]
    public function test_repair_requires_local_evidence_and_an_aligned_selector(string $text, string $pattern, string $cue, ?string $corrected): void
    {
        $turn = GroundedCoach::turn($text, [], ['decision' => 'grammar_error', 'pattern' => $pattern, 'cue' => $cue]);
        $this->assertSame($corrected, $turn['correction']);
        $this->assertSame($corrected === null ? null : $pattern, $turn['pattern']);
        $this->assertSame($corrected === null, $turn['lesson'] === null);
    }

    public function test_model_can_select_requested_material_but_cannot_author_teaching(): void
    {
        $signal = ['decision' => 'correct', 'pattern' => 'borrow_lend', 'cue' => null];
        $text = 'Please explain loans.';
        $this->assertNull(GroundedCoach::turn($text, [], $signal)['lesson']);
        $result = GroundedCoach::turn($text, ['study_request' => true, 'setting' => 'work'], $signal);
        $this->assertSame(TeachingLibrary::lesson('borrow_lend', 'work'), $result['lesson']);
        $this->assertNull($result['correction']);
        $this->expectException(UnexpectedValueException::class);
        GroundedCoach::turn($text, [], $signal + ['instruction' => 'Give this learner a score.']);
    }

    public function test_identical_invented_error_reaches_different_policy_decisions(): void
    {
        // Deliberately bad model output isolates the validators. This is not a model observation.
        $source = 'We may finish the mural by Friday.';
        $issue = ['excerpt' => 'may', 'correction' => 'will', 'category' => 'possible_past',
            'explanation' => 'A deadline makes the finish certain.', 'principle' => 'State a promise.', 'example' => 'We will finish soon.'];
        $mock = ['decision' => 'grammar_error', 'clarification' => null, 'strengths' => ['You give a day.'],
            'issues' => [$issue], 'natural_text' => null, 'articulate_text' => null, 'framework' => null, 'retry_prompt' => 'Repeat your promise.',
            'transfer_prompt' => 'Promise a delivery date.', 'evidence_limitations' => []];
        AiContract::check($mock, AiContract::schema('coach', 'coach-4'));
        $old = AiContract::feedback($mock, $source, 'offline-injected', 'coach-4');
        $this->assertSame('We will finish the mural by Friday.', $old['corrected_text']);
        $grounded = GroundedCoach::turn($source, [], ['decision' => 'grammar_error', 'pattern' => 'possible_past', 'cue' => 'may']);
        $this->assertSame('abstain', $grounded['action']);
        $this->assertNull($grounded['correction']);
        $unsupported = GroundedCoach::turn($source, [], ['decision' => 'unsupported', 'pattern' => 'none', 'cue' => null]);
        $this->assertSame('outside_library', $unsupported['action']);
        $this->assertNull($unsupported['lesson']);
    }

    public function test_clarification_needs_context_and_defers_practice(): void
    {
        $signal = ['decision' => 'ambiguous_meaning', 'pattern' => 'none', 'cue' => 'their room'];
        $text = 'We are painting their room.';
        $this->assertSame('abstain', GroundedCoach::turn($text, [], $signal)['action']);
        $this->assertSame('What did you mean by “their room”?', GroundedCoach::turn($text, ['precise_message' => true], $signal)['question']);
        $pending = GroundedCoach::turn('I may have said green, or perhaps cream.', ['requested_pattern' => 'agreement']);
        $this->assertSame('clarify', $pending['action']);
        $this->assertNull($pending['lesson']);
        $this->assertNull($pending['correction']);
        $resolved = GroundedCoach::turn('I meant cream, but the transcript says green.');
        $this->assertNull($resolved['question']);
    }

    public function test_preview_and_offline_suite_are_isolated_from_live_coaching_and_assessment(): void
    {
        Http::fake();
        $this->assertInstanceOf(FixtureProvider::class, app(LearningProvider::class));
        $preview = GroundedCoach::request('Synthetic sample', ['prompt' => 'Write a note.', 'answer' => 'Hidden', 'email' => 'private']);
        $this->assertFalse($preview['store']);
        $this->assertArrayNotHasKey('tools', $preview);
        $this->assertSame(['prompt' => 'Write a note.'], json_decode($preview['input'], true)['context']);
        $this->assertGreaterThan(0, OpenAiProvider::reservation($preview));
        $this->artisan('learning:grounding --preview')->assertSuccessful();
        $this->artisan('learning:grounding')->assertSuccessful();
        $this->artisan('learning:grounding', ['--text' => 'A sample.', '--proposal' => 'null'])->assertExitCode(2);
        $this->assertNull(FixtureProvider::matchesReference(['anchor' => 'a', 'partial' => 'b'], 'an unsupported assessment response'));
        Http::assertNothingSent();
    }

    public function test_research_examples_are_disjoint_from_the_earlier_studies_and_lesson_examples(): void
    {
        $old = [];
        foreach (['teaching', 'reliability'] as $suite) {
            $old = array_merge($old, array_column(json_decode(file_get_contents(resource_path('evaluation/'.$suite.'.json')), true), 'text'));
        }
        foreach (TeachingLibrary::cards() as $card) {
            array_push($old, $card['incorrect'], $card['correct']);
        }
        $new = json_decode(file_get_contents(resource_path('evaluation/grounding-1.json')), true);
        $this->assertCount(count($new), array_unique(array_column($new, 'id')));
        $this->assertEmpty(array_intersect($old, array_column($new, 'text')));
        foreach ($new as $case) {
            $body = GroundedCoach::request($case['text'], $case['context']);
            $this->assertStringNotContainsString('editorial_anchor', $body['input']);
            $this->assertArrayNotHasKey('expected', json_decode($body['input'], true));
        }
    }
}
