<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('qris_enabled')->default(true);
            $table->string('qris_image_path')->nullable();
            $table->boolean('bank_transfer_enabled')->default(true);
            $table->json('bank_accounts')->nullable();
            $table->boolean('cod_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_settings');
    }
};
