<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class Recording extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $hidden = ['audio', 'fingerprint'];

    protected function casts(): array
    {
        return ['audio' => 'encrypted', 'expires_at' => 'datetime'];
    }

    public static function available(string $owner, string $id): self
    {
        return self::where('user_id', $owner)->whereNotNull('audio')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->findOrFail($id);
    }
}
