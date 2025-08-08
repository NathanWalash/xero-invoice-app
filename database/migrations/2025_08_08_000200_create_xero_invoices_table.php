<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('xero_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->uuid('xero_invoice_id')->unique();
            $table->string('invoice_number')->nullable();
            $table->date('invoice_date');
            $table->decimal('subtotal', 18, 2);
            $table->string('status', 20)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->timestamps();

            $table->index(['client_id', 'invoice_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xero_invoices');
    }
};

