<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recordings', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->uuid('request_id');
            $t->longText('audio')->nullable();
            $t->string('fingerprint', 64)->nullable();
            $t->float('seconds')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
            $t->unique(['user_id', 'request_id']);
        });
        Schema::create('attempts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->uuid('request_id');
            $t->foreignUuid('recording_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignUuid('parent_id')->nullable();
            $t->string('skill');
            $t->string('task');
            $t->string('phase');
            $t->string('state');
            $t->text('response')->nullable();
            $t->text('feedback')->nullable();
            $t->unsignedSmallInteger('runs')->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'request_id']);
            $t->index(['user_id', 'created_at']);
        });
        Schema::table('attempts', fn (Blueprint $t) => $t->foreign('parent_id')->references('id')->on('attempts')->cascadeOnDelete());
        Schema::create('jobs', function (Blueprint $t) {
            $t->id();
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique();
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['failed_jobs', 'jobs', 'attempts', 'recordings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
