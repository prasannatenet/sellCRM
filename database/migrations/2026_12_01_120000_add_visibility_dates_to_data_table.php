<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data', function (Blueprint $table): void {
            $table->date('visibility_from')->nullable()->after('allocated_team_id');
            $table->date('visibility_until')->nullable()->after('visibility_from');
        });
    }

    public function down(): void
    {
        Schema::table('data', function (Blueprint $table): void {
            $table->dropColumn(['visibility_from', 'visibility_until']);
        });
    }
};
