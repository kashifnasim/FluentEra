<?php

namespace App\Learning;

use App\Models\Attempt;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class Review
{
    private const PROMPTS = [
        'say_tell' => [
            ['Yesterday Maya ___ Leo the shop was closed. Choose said or told.', 'told'],
            ['At breakfast Leo ___ that the train was early. Choose said or told.', 'said'],
            ['Please ___ the new volunteer where to leave the keys. Choose say or tell.', 'tell'],
            ['What did Maya ___ to the driver? Choose say or tell.', 'say'],
        ],
        'possible_past' => [
            ['The spare key might ___ fallen behind the desk. Choose have or has.', 'have'],
            ['The driver may ___ missed the turning. Choose have or has.', 'have'],
            ['The shop could ___ closed early. Choose have or has.', 'have'],
            ['The ticket might ___ arrived yesterday. Choose have or has.', 'have'],
        ],
        'past_negative' => [
            ['We did not ___ the bus. Use take.', 'take'], ['I did not ___ the sign. Use see.', 'see'], ['They did not ___ early. Use leave.', 'leave'], ['She did not ___ the shop. Use find.', 'find'],
        ],
        'agreement' => [
            ['Each guide ___ a map. Use have.', 'has'], ['The two paths ___ near the lake. Use meet.', 'meet'], ['The last bus ___ early. Use leave.', 'leaves'], ['My neighbours ___ here. Use live.', 'live'],
        ],
        'preposition' => [
            ['We will meet ___ noon. Use a time preposition.', 'at'], ['The concert is ___ Friday. Use a time preposition.', 'on'], ['We moved here ___ July. Use a time preposition.', 'in'], ['The shop opens ___ nine o’clock. Use a time preposition.', 'at'],
        ],
        'word_choice' => [
            ['Can I ___ your pen for a moment? Choose borrow or lend.', 'borrow'], ['Could you ___ me a pen? Choose borrow or lend.', 'lend'], ['We will ___ the bus. Choose catch or hold.', 'catch'], ['Can you ___ a photo? Choose take or do.', 'take'],
        ],
        'word_order' => [
            ['Complete the indirect question: I wonder where ___ . Use he / went.', 'he went'], ['I wonder how ___ . Use it / works.', 'it works'], ['Do you know when ___ ? Use she / left.', 'she left'], ['Can you tell me where ___ ? Use it / is.', 'it is'],
        ],
        'decision_collocation' => [
            ['Yesterday the group ___ a decision about the route. Use make.', 'made'],
            ['Tomorrow we will ___ a decision about the room.', 'make'],
            ['They have ___ a decision about the date.', 'made'],
            ['She is ___ a decision about the next stop.', 'making'],
        ],
        'question_order' => [
            ['Where is the shop? Complete the polite question: Could you tell me where ___?', 'the shop is'],
            ['Where is the office? Could you tell me where ___?', 'the office is'],
            ['When does the bus leave? Do you know when ___?', 'the bus leaves'],
            ['Where do the guides meet? Do you know where ___?', 'the guides meet'],
        ],
        'verb_pattern' => [
            ['I look forward to ___ the class. Use join.', 'joining'],
            ['We look forward to ___ you. Use see.', 'seeing'],
            ['She looks forward to ___ outside. Use work.', 'working'],
            ['They look forward to ___ the trail. Use explore.', 'exploring'],
        ],
        'since_duration' => [
            ['The lab has been open ___ six months.', 'for'], ['We have met here ___ last April.', 'since'], ['Mila has taught art ___ five years.', 'for'], ['The office has used this room ___ Monday.', 'since'], ['The ferry has served the island ___ decades.', 'for'], ['They have shared a desk ___ January.', 'since'], ['The shop has been closed ___ two weeks.', 'for'], ['The team has trained here ___ spring.', 'since'],
        ],
        'article_sound' => [
            ['We need ___ umbrella.', 'an'], ['I packed ___ coat.', 'a'], ['She made ___ offer.', 'an'], ['He borrowed ___ map.', 'a'], ['Please send ___ invitation.', 'an'], ['They found ___ key.', 'a'], ['It was ___ honour.', 'an'], ['It was ___ useful idea.', 'a'],
        ],
        'past_time' => [
            ['Yesterday I ___ to the station. Use the past of go.', 'went'], ['Last week we ___ a letter. Use the past of write.', 'wrote'], ['On Monday she ___ the parcel. Use the past of send.', 'sent'], ['Two days ago he ___ the answer. Use the past of know.', 'knew'], ['Last night I ___ your book. Use the past of find.', 'found'], ['Yesterday we ___ the train. Use the past of take.', 'took'], ['Last month I ___ a cake. Use the past of make.', 'made'], ['This morning she ___ early. Use the past of leave.', 'left'],
        ],
    ];

    /** Preview an existing spaced-review exercise without creating learner evidence. */
    public static function firstExercise(string $pattern): ?string
    {
        return self::PROMPTS[$pattern][0][0] ?? null;
    }

    public static function remember(User $user, Attempt $a, array $feedback): void
    {
        if ($a->phase !== 'initial') {
            return;
        }
        $date = now($user->settings()['timezone'])->startOfDay();
        foreach ($feedback['issues'] as $issue) {
            $pattern = $issue['category'];
            if (! isset(self::PROMPTS[$pattern])) {
                continue;
            }
            $r = ReviewItem::firstOrCreate(['user_id' => $user->id, 'pattern' => $pattern], ['due' => $date->copy()->addDay()->toDateString(), 'sources' => []]);
            $r = ReviewItem::whereKey($r->id)->lockForUpdate()->firstOrFail();
            $sources = $r->sources;
            if (in_array($a->task, array_column($sources, 'task'), true)) {
                continue;
            }
            $sources[] = ['task' => $a->task, 'attempt_id' => $a->id];
            $r->update(['sources' => $sources, 'withdrawn_at' => null, 'stage' => 0, 'due' => $date->copy()->addDay()->toDateString()]);
        }
    }

    public static function removeSource(Attempt $attempt, array $issues): void
    {
        $items = ReviewItem::where('user_id', $attempt->user_id)->whereIn('pattern', array_column($issues, 'category'))->lockForUpdate()->get();
        foreach ($items as $item) {
            $sources = array_values(array_filter($item->sources, fn ($source) => $source['attempt_id'] !== $attempt->id));
            if (count($sources) !== count($item->sources)) {
                $item->update(['sources' => $sources, 'withdrawn_at' => $sources ? null : now()]);
            }
        }
    }

    public static function prompt(ReviewItem $r): ?array
    {
        if ($r->withdrawn_at) {
            return null;
        }
        $seen = DB::table('review_answers')->where('review_id', $r->id)->pluck('prompt_id')->all();
        foreach (self::PROMPTS[$r->pattern] as $i => [$text,$key]) {
            $id = $r->pattern.'.'.$i;
            if (! in_array($id, $seen, true)) {
                return ['id' => $r->id, 'prompt_id' => $id, 'prompt' => $text, 'pattern' => str_replace('_', ' ', $r->pattern), 'recurring' => count($r->sources) > 1, 'due' => $r->due];
            }
        }

        return null;
    }

    public static function submit(ReviewItem $r, string $id, string $answer, string $zone): array
    {
        $old = DB::table('review_answers')->where('review_id', $r->id)->where('prompt_id', $id)->first();
        if ($old) {
            return self::result($r, $id, (bool) $old->met);
        }
        $date = now($zone)->startOfDay();
        abort_if($r->due > $date->toDateString(), 409, 'This pattern is scheduled for later.');
        $prompt = self::prompt($r);
        abort_unless($prompt && $prompt['prompt_id'] === $id, 409, 'Open the current review.');
        $index = (int) explode('.', $id)[1];
        $key = self::PROMPTS[$r->pattern][$index][1];
        $met = strtolower(trim($answer, " \t\n\r.")) === $key;
        DB::table('review_answers')->insert(['review_id' => $r->id, 'prompt_id' => $id, 'met' => $met, 'created_at' => now()]);
        $stage = $met ? min(3, $r->stage + 1) : 0;
        $r->update(['stage' => $stage, 'due' => $date->addDays([1, 3, 7, 14][$stage])->toDateString()]);

        return self::result($r, $id, $met);
    }

    private static function result(ReviewItem $r, string $id, bool $met): array
    {
        [$text,$word] = self::PROMPTS[$r->pattern][(int) explode('.', $id)[1]];

        return ['message' => ($met ? 'That fits. ' : 'Try this form. ').str_replace('___', $word, explode(' Use the past', $text)[0]), 'due' => $r->due];
    }
}
