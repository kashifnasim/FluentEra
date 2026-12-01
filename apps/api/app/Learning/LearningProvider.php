<?php

namespace App\Learning;

use App\Models\User;

interface LearningProvider
{
    public function coach(User $user, string $key, string $text, array $context): string;

    public function assess(User $user, string $key, array $item, string $text): array;

    public function lessons(User $user, string $key, array $context): array;
}
