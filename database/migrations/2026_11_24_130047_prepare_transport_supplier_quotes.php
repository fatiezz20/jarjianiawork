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
        Schema::table('transports', function (Blueprint $table): void {
            $table->foreignUuid('transporteur_id')->nullable()->change();
        });

        Schema::table('transport_devis', function (Blueprint $table): void {
            $table->foreignUuid('transport_lien_partage_id')->nullable()
                ->constrained('transport_liens_partage')->restrictOnDelete();
            $table->json('infos_prestataire')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transports', function (Blueprint $table): void {
            $table->foreignUuid('transporteur_id')->nullable(false)->change();
        });

        Schema::table('transport_devis', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('transport_lien_partage_id');
            $table->dropColumn('infos_prestataire');
        });
    }
};
