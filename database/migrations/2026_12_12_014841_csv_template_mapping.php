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
        Schema::create('csv_template_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('signature', 64)->unique();
            $table->string('name');
            $table->json('headers');
            $table->json('columns');
            $table->string('default_unit')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('csv_template_mappings');
    }
};
