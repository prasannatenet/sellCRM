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
        Schema::table('leads', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->string('lead_type')->nullable();
            $table->date('meeting_start_date')->nullable();
            $table->date('meeting_due_date')->nullable();
            $table->text('notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn([
                'email',
                'lead_type',
                'meeting_start_date',
                'meeting_due_date',
                'notes',
            ]);
        });
    }
};
