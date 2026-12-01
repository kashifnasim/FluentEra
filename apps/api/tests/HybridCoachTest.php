<?php

namespace Tests;

use App\Learning\HybridCoach;
use App\Learning\TeachingLibrary;
use App\Learning\TransferSession;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

final class HybridCoachTest extends TestCase
{
    private function checks(string $text, string $edit): array
    {
        $out = [];
        foreach (HybridCoach::VARIETIES as $locale) {
            $out[$text][$locale] = [['rule' => 'EN_A_VS_AN', 'suggestions' => [$edit]]];
            $out[$edit][$locale] = [];
        }

        return $out;
    }

    private function turn(string $text, string $edit, array $checks = [], array $context = []): array
    {
        return HybridCoach::decide($text, $context, 'grammar_error', ['corrected_text' => $edit, 'issues' => [['excerpt' => $text, 'correction' => $edit]]], $checks);
    }

    public function test_independent_sources_can_both_propose_and_confirm_without_overriding_meaning(): void
    {
        $text = 'Bring a empty tray unless the guest calls by 5.';
        $edit = str_replace('a empty', 'an empty', $text);
        $checks = $this->checks($text, $edit);
        $result = $this->turn($text, $edit, $checks);
        $this->assertSame($edit, $result['correction']);
        $this->assertSame('article_sound', $result['evidence'][0]['pattern']);
        $grounded = HybridCoach::teach($result, 'work');
        $this->assertSame($result['correction'], $grounded['correction']);
        $this->assertCount(2, $grounded['lessons']['article_sound']['practice']['frames']);
        $miss = HybridCoach::decide($text, [], 'correct', [], $checks);
        $this->assertSame('languagetool', $miss['recognizer']);
        $this->assertSame($edit, $miss['correction']);
        $checks[$edit]['en-GB'] = $checks[$text]['en-GB'];
        $this->assertNull($this->turn($text, $edit, $checks)['correction']);
        unset($checks[$edit]['en-GB']);
        $this->assertNull($this->turn($text, $edit, $checks)['correction']);
        $this->assertNull($this->turn($text, $edit, [])['correction']);
    }

    public static function changes(): array
    {
        return [
            ['They might have posted at 4.', 'They must have posted at 4.'],
            ['Unless Fran pays, do not send two vouchers.', 'If Fran pays, send two vouchers.'],
            ['Ask the client on July 12.', 'Ask our team on July 13.'],
            ['Her favourite colour is grey.', 'Her favorite color is gray.'],
            ['Use an historic description.', 'Use a historic description.'],
            ['Copy “a empty tray” exactly.', 'Copy “an empty tray” exactly.'],
        ];
    }

    #[DataProvider('changes')]
    public function test_unanimous_tool_suggestions_cannot_authorise_these_edits(string $text, string $edit): void
    {
        $this->assertNull($this->turn($text, $edit, $this->checks($text, $edit))['correction']);
    }

    public function test_disputed_text_and_material_ambiguity_defer_instruction(): void
    {
        $text = 'We did not chose glass.';
        $fix = 'We did not choose glass.';
        $this->assertSame($fix, $this->turn($text, $fix)['correction']);
        $turn = $this->turn($text, $fix, [], ['disputed' => true]);
        $this->assertSame('clarify', $turn['action']);
        $this->assertEmpty(HybridCoach::teach($turn, 'work')['lessons']);
        $turn = HybridCoach::decide('Ali told Dana that they would collect it.', ['precision_needed' => true], 'correct', [], []);
        $this->assertSame('clarify', $turn['action']);
        $this->assertNull($turn['correction']);
        $unsupported = $this->turn('We must to wait today.', 'We must wait today.');
        $this->assertSame('verified', $unsupported['action']);
        $this->assertEmpty(HybridCoach::teach($unsupported, 'work')['lessons']);
    }

    public function test_one_bad_edit_withholds_the_whole_candidate(): void
    {
        $source = 'Bring a empty case for Mae at noon.';
        $step = 'Bring an empty case for Mae at noon.';
        $feedback = ['issues' => [['excerpt' => 'a empty', 'correction' => 'an empty'], ['excerpt' => 'noon', 'correction' => 'ten']], 'corrected_text' => 'Bring an empty case for Mae at ten.'];
        $turn = HybridCoach::decide($source, [], 'grammar_error', $feedback, $this->checks($source, $step));
        $this->assertNull($turn['correction']);
        $this->assertCount(2, $turn['evidence']);
        $this->assertSame('indefinite_article_same_noun', $turn['evidence'][0]['semantic_proof']);
    }

    public function test_every_existing_topic_has_choice_production_and_later_unprompted_recall(): void
    {
        $date = new DateTimeImmutable('2026-01-01T20:00:00Z');
        $cards = TeachingLibrary::cards();
        $this->assertCount(15, $cards);
        foreach (array_keys($cards) as $id) {
            $repair = 'They might not have stayed without a ticket.';
            $prompt = TransferSession::prompt($id, $repair);
            $this->assertCount(2, $prompt['frames']);
            $this->assertStringContainsString('___', $prompt['frames'][0]);
            $this->assertArrayNotHasKey('delayed', $prompt);
            $this->assertArrayNotHasKey('accept', $prompt);
            $this->assertNull(TransferSession::delayed($id, $repair, $date, $date->modify('+71 hours')));
            $late = TransferSession::delayed($id, $repair, $date, $date->modify('+72 hours'));
            $this->assertNotEmpty($late);
            $this->assertNotSame($prompt['production'], $late);
        }
        $this->assertSame('revisit_choice', TransferSession::review('say_tell', '', ['said', 'said'], 'Okay')['state']);
        $this->assertSame('awaiting_own_message', TransferSession::review('say_tell', '', ['told', 'said'], '')['state']);
        $this->assertSame('awaiting_teacher_review', TransferSession::review('say_tell', '', ['told', 'said'], 'Okay')['state']);
        $this->assertStringContainsString('impossible', TransferSession::prompt('possible_past', 'We could not have entered.')['production']);
        $uncertain = TransferSession::prompt('possible_past', 'We might not have left without her.')['production'];
        $this->assertStringContainsString('Leave open', $uncertain);
        $this->assertStringContainsString('depended on', $uncertain);
    }
}
