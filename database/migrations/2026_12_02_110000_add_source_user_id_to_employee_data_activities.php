<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_data_activities', function (Blueprint $table): void {
            $table->foreignId('source_user_id')->nullable()->after('recipient_user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employee_data_activities', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('source_user_id');
        });
    }
};
