<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_payment_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('overrides_legacy_qr')->default(false);
            $table->string('qr_image_path', 100)->nullable();
            $table->string('bank_name', 80)->nullable();
            $table->string('account_holder', 120)->nullable();
            $table->string('account_number', 20)->nullable();
            $table->timestamps();
        });

        DB::table('shop_payment_settings')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_payment_settings');
    }
};
