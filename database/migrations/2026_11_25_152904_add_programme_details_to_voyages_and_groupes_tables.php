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
        Schema::table('voyages', function (Blueprint $table): void {
            $table->text('programme_inclus')->nullable();
            $table->text('programme_non_inclus')->nullable();
        });

        Schema::table('groupes', function (Blueprint $table): void {
            $table->date('programme_date_debut')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('groupes', function (Blueprint $table): void {
            $table->dropColumn('programme_date_debut');
        });

        Schema::table('voyages', function (Blueprint $table): void {
            $table->dropColumn(['programme_inclus', 'programme_non_inclus']);
        });
    }
};
