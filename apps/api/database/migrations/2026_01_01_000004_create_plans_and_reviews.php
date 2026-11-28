<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_plans', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->date('local_date');
            $t->string('timezone');
            $t->smallInteger('minutes');
            $t->text('tasks');
            $t->timestamps();
            $t->unique(['user_id', 'local_date']);
        });
        Schema::table('attempts', fn (Blueprint $t) => $t->foreignUuid('plan_id')->nullable()->constrained('daily_plans')->nullOnDelete());
        Schema::create('review_items', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->string('pattern');
            $t->smallInteger('stage')->default(0);
            $t->date('due');
            $t->json('sources');
            $t->timestamps();
            $t->unique(['user_id', 'pattern']);
            $t->index(['user_id', 'due']);
        });
        Schema::create('review_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('review_id')->constrained('review_items')->cascadeOnDelete();
            $t->string('prompt_id');
            $t->boolean('met');
            $t->timestamp('created_at');
            $t->unique(['review_id', 'prompt_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_answers');
        Schema::dropIfExists('review_items');
        Schema::table('attempts', fn (Blueprint $t) => $t->dropConstrainedForeignId('plan_id'));
        Schema::dropIfExists('daily_plans');
    }
};
