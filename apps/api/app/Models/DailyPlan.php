<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class DailyPlan extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['lessons' => 'encrypted:array', 'tasks' => 'encrypted:array', 'review' => 'encrypted:array', 'skipped' => 'array'];
    }
}
