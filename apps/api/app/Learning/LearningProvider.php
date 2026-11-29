<?php

namespace App\Learning;

interface LearningProvider
{
    /** Return null when this audio cannot be transcribed. */
    public function transcript(string $fingerprint): ?string;

    /** The caller validates the structured response before persisting any feedback. */
    public function coach(string $learnerText, string $transferPrompt, array $observations = [], ?string $framework = null): string;

    /** A null result means the adapter cannot evaluate this independent productive response. */
    public function matchesReference(array $task, string $response): ?bool;
}
