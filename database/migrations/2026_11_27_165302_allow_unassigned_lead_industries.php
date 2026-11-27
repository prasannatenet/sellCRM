<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('industry_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('leads')->whereNull('industry_id')->exists()) {
            throw new RuntimeException('Cannot require a lead industry while unassigned leads exist.');
        }

        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('industry_id')->nullable(false)->change();
        });
    }
};
