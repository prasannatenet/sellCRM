<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_call_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('data_id')->constrained('data')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('phone_number', 50);
            $table->timestamp('called_at');
            $table->timestamps();
            $table->index(['data_id', 'called_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_call_logs');
    }
};
