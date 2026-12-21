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
        Schema::create('groupe_agences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('groupe_id')->constrained('groupes');
            $table->foreignUuid('voyage_agence_id')->constrained('voyage_agences');
            $table->unique(['groupe_id', 'voyage_agence_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('groupe_agences');
    }
};
