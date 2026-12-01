<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_activity_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('work_started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->string('work_state', 20)->default('working');
            $table->string('engagement_state', 20)->default('active');
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('active_seconds')->default(0);
            $table->unsignedInteger('break_seconds')->default(0);
            $table->unsignedInteger('idle_seconds')->default(0);
            $table->unsignedInteger('hidden_seconds')->default(0);
            $table->unsignedInteger('tab_switch_count')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'work_started_at']);
            $table->index(['user_id', 'last_heartbeat_at']);
        });

        Schema::create('employee_data_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('data_id')->nullable()->constrained('data')->nullOnDelete();
            $table->string('event_type', 30);
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['user_id', 'occurred_at']);
            $table->index(['data_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_data_activities');
        Schema::dropIfExists('employee_activity_sessions');
    }
};
