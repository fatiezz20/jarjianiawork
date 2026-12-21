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
        Schema::create('dossiers_clients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('groupe_agence_id')->constrained('groupe_agences');
            $table->string('reference')->unique();
            $table->string('nom_dossier');
            $table->enum('type_dossier', ['individuel', 'couple', 'famille', 'amis']);
            $table->string('statut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dossiers_clients');
    }
};
