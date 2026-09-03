<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('avatar_url')->nullable();
            $table->string('telephone')->nullable();
            $table->string('entreprise')->nullable();
            $table->string('password');
            $table->string('cle_api')->unique();
            $table->string('statut')->default('actif');
            $table->string('role')->default('merchant');
            $table->string('country')->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('discovery_source')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
