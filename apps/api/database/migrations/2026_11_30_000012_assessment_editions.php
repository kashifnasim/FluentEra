<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_runs', function (Blueprint $table) {
            $table->string('bank_edition')->default('original-1');
            $table->dropUnique(['user_id', 'pool']);
            $table->unique(['user_id', 'pool', 'learning_provider', 'bank_edition'], 'assessment_edition_pool');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_runs', function (Blueprint $table) {
            $table->unique(['user_id', 'pool']);
            $table->dropUnique('assessment_edition_pool');
            $table->dropColumn('bank_edition');
        });
    }
};
