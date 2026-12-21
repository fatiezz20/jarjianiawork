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
        Schema::create('documents_passagers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('passager_id')->constrained('passagers')->cascadeOnDelete();
            $table->string('type_document', 32);
            $table->string('fichier_path');
            $table->string('mime_type', 127);
            $table->timestamps();
            $table->index(['passager_id', 'type_document']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents_passagers');
    }
};
