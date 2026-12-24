<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('base_unit', 24);
            $table->bigInteger('on_hand')->default(0);
            $table->bigInteger('low_stock_at')->default(0);
            $table->unsignedBigInteger('stock_version')->default(0);
            $table->timestamps();
        });

        Schema::create('inventory_recipes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            if (\Illuminate\Support\Facades\DB::getDriverName() === 'mariadb' && version_compare(\Illuminate\Support\Facades\DB::selectOne('SELECT VERSION() AS version')->version, '10.2.7', '<')) $table->longText('lines'); else $table->json('lines');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at');
            $table->index(['menu_item_id', 'id']);
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->string('ingredient_name', 120);
            $table->string('base_unit', 24);
            $table->string('kind', 16);
            $table->bigInteger('before');
            $table->bigInteger('delta');
            $table->bigInteger('after');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recorded_by')->nullable();
            $table->string('reason', 240)->nullable();
            $table->string('reference', 120)->nullable();
            $table->uuid('request_id')->nullable();
            $table->char('request_hash', 64)->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            if (\Illuminate\Support\Facades\DB::getDriverName() === 'mariadb' && version_compare(\Illuminate\Support\Facades\DB::selectOne('SELECT VERSION() AS version')->version, '10.2.7', '<')) $table->longText('order_usage')->nullable(); else $table->json('order_usage')->nullable();
            $table->timestamp('created_at');
            $table->unique(['ingredient_id', 'request_id']);
            $table->unique(['ingredient_id', 'order_id']);
            $table->index(['kind', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_recipes');
        Schema::dropIfExists('ingredients');
    }
};
