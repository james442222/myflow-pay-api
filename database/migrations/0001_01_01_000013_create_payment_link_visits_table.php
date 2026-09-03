<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_link_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_link_id')->constrained('payment_links')->cascadeOnDelete();
            $table->string('ip_address')->nullable();
            $table->string('country_code', 5)->nullable();
            $table->string('country_name')->nullable();
            $table->string('device_type')->nullable();
            $table->string('browser')->nullable();
            $table->string('os')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_link_visits');
    }
};
