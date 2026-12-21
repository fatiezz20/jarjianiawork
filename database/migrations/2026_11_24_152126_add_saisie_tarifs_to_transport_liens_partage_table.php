<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transport_liens_partage', function (Blueprint $table): void {
            $table->boolean('saisie_tarifs')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('transport_liens_partage')->where('saisie_tarifs', true)->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        Schema::table('transport_liens_partage', function (Blueprint $table): void {
            $table->dropColumn('saisie_tarifs');
        });
    }
};
