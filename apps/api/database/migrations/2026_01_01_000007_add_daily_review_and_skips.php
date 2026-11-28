<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_plans', function (Blueprint $t) {
            $t->text('review')->nullable();
            $t->json('skipped')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('daily_plans', fn (Blueprint $t) => $t->dropColumn(['review', 'skipped']));
    }
};
