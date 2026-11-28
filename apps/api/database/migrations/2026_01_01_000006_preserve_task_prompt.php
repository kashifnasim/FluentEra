<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $t) {
            $t->text('prompt')->nullable();
            $t->string('bank_version')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attempts', fn (Blueprint $t) => $t->dropColumn(['prompt', 'bank_version']));
    }
};
