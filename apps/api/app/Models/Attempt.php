<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class Attempt extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['speech' => 'encrypted:array', 'prompt' => 'encrypted', 'response' => 'encrypted', 'feedback' => 'encrypted:array'];
    }
}
