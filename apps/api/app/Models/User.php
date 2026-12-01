<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

final class User extends Authenticatable
{
    use HasApiTokens, HasUuids;

    protected $fillable = ['email', 'password'];

    protected $hidden = ['password', 'verification_hash', 'verification_expires_at', 'profile'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'profile' => 'encrypted:array', 'verification_expires_at' => 'datetime', 'email_verified_at' => 'datetime'];
    }

    public function settings(): array
    {
        return ['account_id' => $this->id, 'learning_provider' => config('learning.provider')] + ($this->profile ?? []) + [
            'goal' => '', 'interests' => '', 'timezone' => 'UTC', 'minutes' => 20, 'target' => 'B2',
            'adult' => false, 'microphone' => false, 'ai' => false, 'external_ai' => false, 'save_audio' => false, 'consent_version' => null,
        ];
    }
}
