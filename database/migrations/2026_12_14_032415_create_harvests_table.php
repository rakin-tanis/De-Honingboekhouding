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
        Schema::create('harvests', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('member');
            $table->foreignId('apiary_id')->constrained()->cascadeOnDelete();
            $table->string('colony');
            $table->unsignedInteger('weight_in_grams');
            $table->string('nectar');
            $table->string('notes');
            $table->string('quality');
            $table->string('source_file');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('harvests');
    }
};
