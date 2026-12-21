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
        Schema::create('voyage_agences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('voyage_id')->constrained('voyages');
            $table->foreignUuid('agence_id')->constrained('agences');
            $table->unique(['voyage_id', 'agence_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voyage_agences');
    }
};
