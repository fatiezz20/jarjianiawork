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
        Schema::create('fiches_activites', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('groupe_id')->constrained('groupes');
            $table->string('pays', 120);
            $table->string('categorie', 30);
            $table->unsignedSmallInteger('nombre_personnes');
            $table->char('devise', 3);
            $table->timestamps();
        });

        Schema::create('entrees_activites', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('fiche_activites_id')->constrained('fiches_activites')->cascadeOnDelete();
            $table->unsignedSmallInteger('ordre');
            $table->string('nom');
            $table->decimal('prix_initial', 10, 2)->nullable();
            $table->decimal('prix_final', 10, 2)->nullable();
            $table->unique(['fiche_activites_id', 'ordre']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entrees_activites');
        Schema::dropIfExists('fiches_activites');
    }
};
