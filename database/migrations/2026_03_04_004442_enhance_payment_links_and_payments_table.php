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
        Schema::table('payment_links', function (Blueprint $table) {
            $table->string('digital_file_path')->nullable()->after('image_path');
            $table->string('support_contact')->nullable()->after('digital_file_path');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_link_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            $table->string('customer_name')->nullable()->after('payment_link_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['payment_link_id']);
            $table->dropColumn(['payment_link_id', 'customer_name']);
        });

        Schema::table('payment_links', function (Blueprint $table) {
            $table->dropColumn(['digital_file_path', 'support_contact']);
        });
    }
};
