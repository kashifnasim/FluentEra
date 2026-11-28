<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class AssessmentRun extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['evidence' => 'encrypted:array', 'results' => 'encrypted:array', 'finished_at' => 'datetime'];
    }
}
