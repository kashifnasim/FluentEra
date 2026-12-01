<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_calls', self::columns(...));
    }

    public static function columns(Blueprint $table): void
    {
        $table->string('provider_response_id', 165)->nullable();
    }

    public function down(): void
    {
        Schema::table('ai_calls', fn (Blueprint $table) => $table->dropColumn('provider_response_id'));
    }
};
