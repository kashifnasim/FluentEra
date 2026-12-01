<?php

namespace Tests;

use App\Learning\FormVerification;
use App\Learning\GroundedCoach;
use App\Learning\RecognitionCoach;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use UnexpectedValueException;

final class RecognitionCoachTest extends TestCase
{
    public function test_a_grounded_repair_can_be_verified_despite_a_broad_model_label(): void
    {
        $text = 'Our plumber did not chose brass.';
        $fix = 'Our plumber did not choose brass.';
        $signal = ['decision' => 'grammar_error', 'pattern' => 'other', 'cue' => 'chose', 'correction' => $fix];
        $this->assertNull(GroundedCoach::turn($text)['correction']);
        $turn = RecognitionCoach::turn($text, [], $signal);
        $this->assertSame([$fix, 'past_negative', 'did_base', 'patterns-1'], [$turn['correction'], $turn['pattern'], $turn['proof'], $turn['teaching_source']]);
        foreach ([['cue' => 'plumber'], ['cue' => 'hose'], ['correction' => 'Our plumber did choose brass.'], ['cue' => null]] as $invalid) {
            $unverified = RecognitionCoach::turn($text, [], array_replace($signal, $invalid));
            $this->assertSame('unverified_error', $unverified['action']);
            $this->assertNull($unverified['correction']);
            $this->assertNull($unverified['lesson']);
        }
    }

    public function test_verification_and_lesson_availability_are_independent(): void
    {
        $turn = RecognitionCoach::turn('We must to deliver today.', [], ['decision' => 'unsupported', 'cue' => 'to deliver', 'pattern' => 'none', 'correction' => 'We must deliver today.']);
        $this->assertSame(['verified_form_only', 'modal_bare', null, null], [$turn['action'], $turn['proof'], $turn['lesson'], $turn['teaching_source']]);
        $this->assertSame('unverified_error', RecognitionCoach::turn('She suggested me an idea.', [], ['decision' => 'unsupported', 'pattern' => 'none', 'cue' => null])['action']);
        $this->assertSame('abstain', RecognitionCoach::turn('We may deliver today.')['action']);
        $this->assertSame('clarify', RecognitionCoach::turn('They might has worked here.', ['recognition' => 'disputed'])['action']);
    }

    public static function protectedSources(): array
    {
        return [
            ['We did not saw the board.'], ['They need to depart now.'], ['We might have gone without her.'],
            ['“She did not bought jam” was the example.'], ["He didn't choose this one."],
            ["They may 'to bring' as an example."], ['I could to leave-taking.'],
        ];
    }

    #[DataProvider('protectedSources')]
    public function test_safe_abstention(string $text): void
    {
        $this->assertNull(RecognitionCoach::turn($text)['correction']);
    }

    public function test_cues_cover_the_actual_change_and_preserve_surrounding_details(): void
    {
        $this->assertTrue(FormVerification::covers('I have a umbrella with a tag.', 'I have an umbrella with a tag.', 'a umbrella'));
        $this->assertFalse(FormVerification::covers('I have a umbrella with a tag.', 'I have an umbrella with a tag.', 'a'));
        $this->assertFalse(FormVerification::covers('I have a umbrella.', 'I have an umbrella.', 'umbrella'));
    }

    public function test_practice_transfers_polarity_modality_conditions_and_time(): void
    {
        $a = RecognitionCoach::turn('We could not has built it without the grant.', ['setting' => 'work']);
        $b = RecognitionCoach::turn('We might not has left before the rain.');
        $c = RecognitionCoach::turn('They would has departed if the road had opened.');
        foreach ([[$a, ['colleague', 'impossible', 'condition', 'negative', 'Use could']], [$b, ['uncertain', 'negative', 'Use might']], [$c, ['imagined', 'condition', 'Use would']]] as [$turn, $words]) {
            foreach ($words as $word) {
                $this->assertStringContainsString($word, $turn['lesson']['transfer']);
            }
        }
        $this->assertStringNotContainsString('available option', $a['lesson']['transfer']);
        $this->assertStringContainsString('single described item', RecognitionCoach::turn('I have a invitation for us.')['lesson']['transfer']);
    }

    public function test_research_entrypoint_has_no_transport_and_rejects_malformed_observations(): void
    {
        Http::fake();
        $this->artisan('learning:recognition', ['text' => 'We may catch the bus.'])->assertSuccessful();
        $this->artisan('learning:recognition', ['text' => 'A note.', '--observation' => 'null'])->assertExitCode(2);
        Http::assertNothingSent();
        $this->expectException(UnexpectedValueException::class);
        RecognitionCoach::turn('Any update?', [], ['decision' => 'invent']);
    }
}
