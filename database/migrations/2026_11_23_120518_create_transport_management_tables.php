<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transporteurs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nom', 150);
            $table->string('nom_normalise', 150)->unique();
            $table->string('telephone', 50)->nullable();
            $table->string('whatsapp', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('contact_nom', 150)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('transports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('groupe_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('transporteur_id')->constrained()->restrictOnDelete();
            $table->string('mode_tarification_prevu', 16);
            $table->string('type_vehicule', 20)->nullable();
            $table->string('modele_vehicule', 120)->nullable();
            $table->unsignedSmallInteger('annee_vehicule')->nullable();
            $table->unsignedSmallInteger('capacite')->nullable();
            $table->date('date_debut');
            $table->date('date_fin');
            $table->char('devise', 3);
            $table->string('statut', 20)->default('en_attente');
            $table->timestamps();
        });

        Schema::create('transport_zones', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_id')->constrained()->cascadeOnDelete();
            $table->string('pays', 100);
            $table->string('ville', 100)->nullable();
            $table->unsignedSmallInteger('ordre');
            $table->timestamps();
            $table->index(['transport_id', 'ordre']);
        });

        Schema::create('transport_jours', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('numero_jour');
            $table->date('date');
            $table->string('titre', 150)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('extra_seulement')->default(false);
            $table->unsignedSmallInteger('ordre');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['transport_id', 'ordre']);
        });

        Schema::create('transport_etapes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_jour_id')->constrained('transport_jours')->cascadeOnDelete();
            $table->string('nom_lieu', 200);
            $table->text('description')->nullable();
            $table->time('horaire')->nullable();
            $table->unsignedSmallInteger('ordre');
            $table->timestamps();
            $table->index(['transport_jour_id', 'ordre']);
        });

        Schema::create('transport_devis', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_id')->constrained()->restrictOnDelete();
            $table->string('type_devis', 20);
            $table->string('mode_tarification', 16);
            $table->char('devise', 3);
            $table->decimal('prix_forfait', 14, 4)->nullable();
            $table->unsignedInteger('version');
            $table->unsignedInteger('revision')->default(0);
            $table->string('statut', 20);
            $table->text('notes_generales')->nullable();
            $table->json('circuit_snapshot')->nullable();
            $table->timestamp('soumis_le')->nullable();
            $table->timestamp('accepte_le')->nullable();
            $table->timestamps();
            $table->unique(['transport_id', 'version']);
        });

        Schema::create('transport_devis_jours', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_devis_id')->constrained('transport_devis')->cascadeOnDelete();
            $table->foreignUuid('transport_jour_id')->constrained('transport_jours')->restrictOnDelete();
            $table->decimal('prix', 14, 4)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['transport_devis_id', 'transport_jour_id'], 'transport_devis_jour_unique');
        });

        Schema::create('transport_extras', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('transport_jour_id')->constrained('transport_jours')->restrictOnDelete();
            $table->date('date');
            $table->string('description', 255);
            $table->text('itineraire')->nullable();
            $table->text('notes')->nullable();
            $table->string('statut', 20)->default('en_attente');
            $table->timestamps();
        });

        Schema::create('transport_devis_extras', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_devis_id')->constrained('transport_devis')->cascadeOnDelete();
            $table->foreignUuid('transport_extra_id')->constrained('transport_extras')->restrictOnDelete();
            $table->decimal('prix_propose', 14, 4);
            $table->char('devise', 3);
            $table->string('statut', 20);
            $table->timestamps();
            $table->unique(['transport_devis_id', 'transport_extra_id'], 'transport_devis_extra_unique');
        });

        Schema::create('transport_tips', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_id')->constrained()->restrictOnDelete();
            $table->string('nom_chauffeur', 150)->nullable();
            $table->decimal('montant', 14, 4);
            $table->char('devise', 3);
            $table->date('date_versement')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('transport_liens_partage', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_liens_partage');
        Schema::dropIfExists('transport_tips');
        Schema::dropIfExists('transport_devis_extras');
        Schema::dropIfExists('transport_extras');
        Schema::dropIfExists('transport_devis_jours');
        Schema::dropIfExists('transport_devis');
        Schema::dropIfExists('transport_etapes');
        Schema::dropIfExists('transport_jours');
        Schema::dropIfExists('transport_zones');
        Schema::dropIfExists('transports');
        Schema::dropIfExists('transporteurs');
    }
};
