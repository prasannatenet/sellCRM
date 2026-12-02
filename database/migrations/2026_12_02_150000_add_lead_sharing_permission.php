<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(
            ['slug' => 'lead_sharing'],
            ['name' => 'Lead Sharing', 'group' => 'CRM', 'updated_at' => now(), 'created_at' => now()],
        );
    }

    public function down(): void
    {
        DB::table('permissions')->where('slug', 'lead_sharing')->delete();
    }
};
