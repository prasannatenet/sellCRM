<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_call_logs', function (Blueprint $table): void {
            $table->text('project_quotation')->nullable()->after('phone_number');
            $table->decimal('client_amount', 14, 2)->nullable()->after('project_quotation');
        });
    }

    public function down(): void
    {
        Schema::table('data_call_logs', function (Blueprint $table): void {
            $table->dropColumn(['project_quotation', 'client_amount']);
        });
    }
};
