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
        Schema::create('intervenants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('groupe_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('transport_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('origine', 16)->nullable();
            $table->string('nom', 150);
            $table->string('contact', 50)->nullable();
            $table->string('langue', 50)->nullable();
            $table->string('pays', 120);
            $table->string('ville', 120)->nullable();
            $table->date('date_debut');
            $table->date('date_fin');
            $table->string('mode_tarification', 16);
            $table->decimal('prix', 10, 2)->nullable();
            $table->char('devise', 3)->nullable();
            $table->unsignedSmallInteger('nombre_jours')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intervenants');
    }
};
