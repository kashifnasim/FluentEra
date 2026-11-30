<?php

namespace App\Learning;

final class Workshop
{
    public const LESSONS = [
        ['PREP', 'Make a point, give a reason and an example, then return to your point.', 'Recommend a way to welcome a new colleague.', 'Recommend a change to a shared space.'],
        ['STAR', 'Set the scene, name the task, explain the action and give the result.', 'Describe solving a small practical problem. You may invent a story.', 'Tell a new story about a disrupted journey.'],
        ['What–Why–How', 'Describe the kind of object, what it is for and how it works. Let the listener guess its name.', 'Explain a tool without naming it.', 'Explain a different everyday object to a visitor.'],
        ['Past–Present–Future', 'Describe what used to happen, what happens now and what you expect next.', 'Narrate a typical day and one change to your routine.', 'Describe a hobby you might return to.'],
        ['Problem–Solution–Benefit', 'Name a difficulty, propose a solution and describe its benefit.', 'Offer a way to reduce waiting at a clinic.', 'Offer a way to reduce food waste at an event.'],
        ['Compare–Contrast–Recommend', 'Compare two options on the same point and recommend one.', 'Compare meeting in person and by phone.', 'Compare two ways to learn a new route.'],
        ['Statement–Reason–Example', 'State your idea, explain why and give one concrete example.', 'Give a short opinion about working outside.', 'Give a short opinion about learning with a partner.'],
        ['Three-word story', 'Connect three words in one short fictional story.', 'Tell a story with a key, a ticket and a window.', 'Tell another story with a map, a letter and a bell.'],
        ['Think in English', 'Ask yourself “What am I doing next?” Answer in English, then expand with one detail.', 'Imagine making tea. Narrate each step.', 'Imagine packing a bag. Narrate each step.'],
        ['Listen and shadow', 'Listen once, then repeat a short phrase at your own pace.', 'Repeat the invitation, then make it your own.', 'Invite a friend to a different place.'],
        ['Picture description', 'Separate what you see from what you imagine.', 'Describe this park scene for about 60 seconds. What can you observe, and what might have happened?', 'Imagine arriving at a different meeting place. Describe what you might find.'],
        ['Record and replay', 'Record a short update, listen once and repeat one sentence more clearly.', 'Record a one-minute update on a project. Listen for a place to separate two ideas.', 'Record a new update about a different project.'],
        ['Talk to yourself', 'Narrate the choices you make as you work through a familiar activity.', 'Talk yourself through getting ready for a visitor. Say what you do and why.', 'Talk yourself through preparing for an early journey.'],
    ];

    // The first seven sessions after baseline use seven different speaking techniques.
    private const AFTER_BASELINE = [11, 12, 8, 9, 2, 10, 7, 0, 1, 6, 4, 5, 3];

    public static function scheduled(int $calendarDay, ?int $daysAfterBaseline, string $seed): string
    {
        $index = $daysAfterBaseline > 0
            ? self::AFTER_BASELINE[($daysAfterBaseline - 1) % count(self::AFTER_BASELINE)]
            : $calendarDay % count(self::LESSONS);

        return 'workshop.'.$index.($index === 7 ? '.'.substr(hash('sha256', $seed), 0, 16) : '');
    }

    private static function storyWords(string $seed): array
    {
        $words = ['lantern', 'ticket', 'scarf', 'window', 'key', 'basket', 'map', 'bicycle', 'letter', 'bridge', 'camera', 'shell', 'bell', 'book', 'kite', 'clock'];
        usort($words, fn ($a, $b) => strcmp(hash('sha256', $seed.$a), hash('sha256', $seed.$b)));

        return $words;
    }

    public static function item(int $i, string $phase, ?string $seed = null): array
    {
        abort_unless(isset(self::LESSONS[$i]), 422);
        [$framework,$instruction,$prompt,$transfer] = self::LESSONS[$i];

        if ($i === 7 && $seed !== null) {
            $words = self::storyWords($seed);
            $initialWords = array_slice($words, 0, 3);
            $prompt = 'Tell an original story using these three words: '.implode(', ', $initialWords).'.';
            $transfer = 'Tell a new story using these three words: '.implode(', ', array_slice($words, 3, 3)).'.';
            $instruction = 'The model uses a different trio. In your own story, connect the three words through a problem and its ending.';
        }
        $examples = json_decode(file_get_contents(resource_path('curriculum/workshop-models.json')), true, flags: JSON_THROW_ON_ERROR);

        return ['story_words' => $initialWords ?? [], 'example' => $examples[$i], 'model_audio' => $i <= 10 ? "/stimuli/workshop-$i.mp3" : null, 'picture' => $i === 10 ? '/stimuli/park-bench.png' : null, 'id' => 'workshop.'.$i.($seed !== null ? '.'.$seed : ''), 'skill' => 'speaking', 'descriptor' => $framework.' · '.$instruction, 'level' => null, 'prompt' => $phase === 'transfer' ? $transfer : $prompt, 'transfer' => $transfer];
    }
}
