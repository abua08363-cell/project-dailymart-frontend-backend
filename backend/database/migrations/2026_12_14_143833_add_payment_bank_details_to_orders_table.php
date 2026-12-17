<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_bank', 30)->nullable()->after('payment_method');
            $table->string('payment_account_name', 100)->nullable()->after('payment_bank');
            $table->string('payment_account_number', 40)->nullable()->after('payment_account_name');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_bank',
                'payment_account_name',
                'payment_account_number',
            ]);
        });
    }
};
