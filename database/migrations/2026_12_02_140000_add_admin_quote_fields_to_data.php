<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data', function (Blueprint $table): void {
            $table->text('project_quotation')->nullable();
            $table->decimal('client_amount', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('data', function (Blueprint $table): void {
            $table->dropColumn(['project_quotation', 'client_amount']);
        });
    }
};
