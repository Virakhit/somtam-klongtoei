<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_session_closures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('table_session_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_session_closures');
    }
};
