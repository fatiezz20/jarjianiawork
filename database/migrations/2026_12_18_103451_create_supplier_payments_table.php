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
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('service_type', 32);
            $table->string('service_name');
            $table->string('supplier_name');
            $table->string('source_type', 32)->nullable();
            $table->string('source_id', 36)->nullable();
            $table->foreignUuid('voyage_id')->nullable()->constrained('voyages')->nullOnDelete();
            $table->foreignUuid('groupe_id')->nullable()->constrained('groupes')->nullOnDelete();
            $table->date('group_date')->nullable();
            $table->string('city', 150)->nullable();
            $table->string('payment_type', 32);
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->date('due_date')->nullable();
            $table->string('payment_status', 32)->default('en_attente');
            $table->string('contract_status', 32)->default('non_signe');
            $table->date('signature_date')->nullable();
            $table->string('invoice_path')->nullable();
            $table->string('contract_path')->nullable();
            $table->string('receipt_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['service_type', 'payment_status']);
            $table->index(['voyage_id', 'groupe_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
    }
};
