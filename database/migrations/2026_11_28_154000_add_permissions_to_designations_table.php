<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designations', function (Blueprint $table) {
            $table->boolean('permissions_configured')->default(false);
        });

        Schema::create('designation_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('designation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['designation_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designation_permissions');

        Schema::table('designations', function (Blueprint $table) {
            $table->dropColumn('permissions_configured');
        });
    }
};
