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
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->foreignId('leader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('group')->default('general');
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_team_leader')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['team_id', 'user_id']);
        });

        Schema::create('team_member_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['team_member_id', 'permission_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_id')->nullable()->unique()->after('role');
            $table->string('mobile', 30)->nullable()->after('employee_id');
            $table->boolean('is_active')->default(true)->after('mobile');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['employee_id', 'mobile', 'is_active', 'last_login_at']);
        });

        Schema::dropIfExists('team_member_permissions');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('teams');
    }
};
