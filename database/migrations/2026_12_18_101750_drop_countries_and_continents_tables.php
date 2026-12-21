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
        Schema::dropIfExists('country_voyage');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('continents');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('continents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 8)->unique();
            $table->string('nom');
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('continent_id')->constrained('continents')->restrictOnDelete();
            $table->char('code', 2)->unique();
            $table->string('nom');
            $table->timestamps();
        });

        Schema::create('country_voyage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('voyage_id')->constrained('voyages')->cascadeOnDelete();
            $table->foreignUuid('country_id')->constrained('countries')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['voyage_id', 'country_id']);
        });
    }
};
