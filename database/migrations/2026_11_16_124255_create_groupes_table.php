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
        Schema::create('groupes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('voyage_id')->constrained('voyages');
            $table->string('nom');
            $table->string('reference')->unique();
            $table->date('date_depart');
            $table->date('date_retour');
            $table->integer('capacite')->nullable();
            $table->string('statut')->default('preparation');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('groupes');
    }
};
