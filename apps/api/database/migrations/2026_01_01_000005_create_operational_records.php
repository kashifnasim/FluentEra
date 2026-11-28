<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entitlements', function (Blueprint $t) {
            $t->foreignUuid('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->string('source');
            $t->timestamp('expires_at');
            $t->bigInteger('event_ms');
        });
        Schema::create('billing_events', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at');
        });
        Schema::create('budget_locks', function (Blueprint $t) {
            $t->integer('id')->primary();
        });
        DB::table('budget_locks')->insert(['id' => 1]);
        Schema::create('provider_usage', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignUuid('attempt_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('state');
            $t->unsignedInteger('reserved_cents');
            $t->unsignedInteger('actual_cents')->default(0);
            $t->timestamp('created_at')->index();
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['provider_usage', 'budget_locks', 'billing_events', 'entitlements'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
