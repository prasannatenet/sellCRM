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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('industry_id')->constrained('industries')->restrictOnDelete();
            $table->string('business_name', 255);
            $table->string('contact_name', 150)->nullable();
            $table->string('phone_number', 50)->nullable();
            $table->string('phone_number_normalized', 50)->nullable()->index();
            $table->string('business_number', 50)->nullable();
            $table->string('business_number_normalized', 50)->nullable()->index();
            $table->string('website', 255)->nullable();
            $table->string('linkedin_url', 255)->nullable();
            $table->string('facebook', 255)->nullable();
            $table->string('instagram', 255)->nullable();
            $table->date('calling_date')->nullable();
            $table->date('meeting_date')->nullable();
            $table->time('meeting_start')->nullable();
            $table->time('meeting_end')->nullable();
            $table->index(['owner_id', 'created_at']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
