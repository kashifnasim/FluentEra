<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_calls', self::columns(...));
        Schema::table('attempts', fn (Blueprint $t) => $t->string('learning_provider')->default('fixture'));
        Schema::table('assessment_runs', fn (Blueprint $t) => $t->string('learning_provider')->default('fixture'));
        Schema::table('daily_plans', fn (Blueprint $t) => $t->text('lessons')->nullable());
    }

    public static function columns(Blueprint $t): void
    {
        $t->id();
        $t->string('account_tag', 64)->nullable()->index();
        $t->string('operation', 64)->index();
        $t->string('purpose', 20);
        $t->string('model');
        $t->string('state', 24);
        $t->bigInteger('estimate_nusd');
        $t->bigInteger('usage_nusd')->nullable();
        $t->bigInteger('invoice_nusd')->nullable();
        $t->unsignedInteger('input_tokens')->nullable();
        $t->unsignedInteger('cached_tokens')->nullable();
        $t->unsignedInteger('output_tokens')->nullable();
        $t->unsignedInteger('latency_ms')->nullable();
        $t->timestamp('created_at')->index();
    }

    public function down(): void
    {
        Schema::table('attempts', fn (Blueprint $t) => $t->dropColumn('learning_provider'));
        Schema::table('assessment_runs', fn (Blueprint $t) => $t->dropColumn('learning_provider'));
        Schema::table('daily_plans', fn (Blueprint $t) => $t->dropColumn('lessons'));
        Schema::dropIfExists('ai_calls');
    }
};
