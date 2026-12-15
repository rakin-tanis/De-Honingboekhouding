<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('harvests', function (Blueprint $table) {
            $table->string('nectar')->nullable()->change();
            $table->text('notes')->nullable()->change();
            $table->string('quality')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvests', function (Blueprint $table) {
            $table->string('nectar')->nullable(false)->change();
            $table->string('notes')->nullable(false)->change();
            $table->string('quality')->nullable(false)->change();
        });
    }
};
