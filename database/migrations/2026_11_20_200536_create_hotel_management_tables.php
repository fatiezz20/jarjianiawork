<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('ville');
            $table->string('pays')->nullable();
            $table->string('pays_identite')->virtualAs("coalesce(pays, '')");
            $table->unsignedTinyInteger('etoiles')->nullable();
            $table->text('google_maps_url')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['nom', 'ville', 'pays_identite'], 'hotels_identite_unique');
        });

        Schema::create('voyage_hotels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('voyage_id')->constrained('voyages');
            $table->foreignUuid('hotel_id')->constrained('hotels');
            $table->unsignedSmallInteger('nombre_nuits');
            $table->timestamps();
            $table->unique(['voyage_id', 'hotel_id']);
        });

        Schema::create('tarifs_hotels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('voyage_hotel_id')->constrained('voyage_hotels');
            $table->string('saison');
            $table->date('date_debut');
            $table->date('date_fin');
            $table->decimal('prix_nuit_triple', 12, 2);
            $table->decimal('prix_nuit_double', 12, 2);
            $table->decimal('prix_nuit_single', 12, 2);
            $table->decimal('prix_enfant_0_6', 12, 2)->nullable();
            $table->decimal('prix_enfant_6_11', 12, 2)->nullable();
            $table->decimal('prix_enfant_11_plus', 12, 2)->nullable();
            $table->decimal('taxe', 12, 2)->nullable();
            $table->string('unite_taxe')->nullable();
            $table->string('devise', 3);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['voyage_hotel_id', 'saison', 'date_debut', 'date_fin'], 'tarifs_hotels_periode_unique');
            $table->index(['saison', 'date_debut', 'date_fin'], 'tarifs_hotels_saison_dates_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifs_hotels');
        Schema::dropIfExists('voyage_hotels');
        Schema::dropIfExists('hotels');
    }
};
