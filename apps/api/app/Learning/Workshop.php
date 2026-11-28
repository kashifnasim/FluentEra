<?php

namespace App\Learning;

final class Workshop
{
    public const LESSONS = [
        ['PREP', 'Make a point, give a reason and an example, then return to your point.', 'Recommend a way to welcome a new colleague.', 'Recommend a change to a shared space.'],
        ['STAR', 'Set the scene, name the task, explain the action and give the result.', 'Describe solving a small practical problem. You may invent a story.', 'Tell a new story about a disrupted journey.'],
        ['What–Why–How', 'Name the idea, explain its purpose and describe how it works.', 'Explain a tool without naming it.', 'Explain a different everyday object to a visitor.'],
        ['Past–Present–Future', 'Describe what used to happen, what happens now and what you expect next.', 'Narrate a typical day and one change to your routine.', 'Describe a hobby you might return to.'],
        ['Problem–Solution–Benefit', 'Name a difficulty, propose a solution and describe its benefit.', 'Offer a way to reduce waiting at a clinic.', 'Offer a way to reduce food waste at an event.'],
        ['Compare–Contrast–Recommend', 'Compare two options on the same point and recommend one.', 'Compare meeting in person and by phone.', 'Compare two ways to learn a new route.'],
        ['Statement–Reason–Example', 'State your idea, explain why and give one concrete example.', 'Give a short opinion about working outside.', 'Give a short opinion about learning with a partner.'],
        ['Three-word story', 'Connect three words in one short fictional story.', 'Tell a story with a key, a ticket and a window.', 'Tell another story with a map, a letter and a bell.'],
        ['Think in English', 'Describe one immediate action, then add a detail in English.', 'Imagine making tea. Narrate each step.', 'Imagine packing a bag. Narrate each step.'],
        ['Listen and shadow', 'Listen once, then repeat a short phrase at your own pace.', 'Repeat the invitation, then make it your own.', 'Invite a friend to a different place.'],
        ['Picture description', 'Separate what you see from what you imagine.', 'Describe this park scene. What can you observe, and what might have happened?', 'Imagine arriving at a different meeting place. Describe what you might find.'],
    ];

    public static function item(int $i, string $phase): array
    {
        abort_unless(isset(self::LESSONS[$i]), 422);
        [$framework,$instruction,$prompt,$transfer] = self::LESSONS[$i];

        $examples = json_decode(file_get_contents(resource_path('curriculum/workshop-models.json')), true, flags: JSON_THROW_ON_ERROR);

        return ['example' => $examples[$i], 'model_audio' => "/stimuli/workshop-$i.mp3", 'picture' => $i === 10 ? '/stimuli/park-bench.png' : null, 'id' => 'workshop.'.$i, 'skill' => 'speaking', 'descriptor' => $framework.' · '.$instruction, 'level' => null, 'prompt' => $phase === 'transfer' ? $transfer : $prompt, 'transfer' => $transfer];
    }
}
