<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('payment_link_id')->nullable()->constrained('payment_links')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('customer_email')->nullable();
            $table->decimal('montant', 15, 2);
            $table->string('currency', 3)->default('CDF');
            $table->decimal('commission', 15, 2)->default(0);
            $table->string('numero_telephone');
            $table->string('reference')->unique();
            $table->string('memo')->nullable();
            $table->string('provider_id')->nullable()->index();
            $table->string('statut')->default('en_attente');
            $table->text('motif_echec')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
