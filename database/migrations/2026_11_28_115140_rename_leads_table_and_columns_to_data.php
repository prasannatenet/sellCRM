<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mysql = DB::connection()->getDriverName() === 'mysql';

        // Some installations already use the renamed data table even though
        // this migration was never recorded as complete.
        if (! Schema::hasTable('leads') && Schema::hasTable('data')) {
            if (Schema::hasColumn('data', 'lead_month') && ! Schema::hasColumn('data', 'data_month')) {
                Schema::table('data', fn (Blueprint $table) => $table->renameColumn('lead_month', 'data_month'));
            }
            if (Schema::hasColumn('data', 'lead_type') && ! Schema::hasColumn('data', 'data_type')) {
                Schema::table('data', fn (Blueprint $table) => $table->renameColumn('lead_type', 'data_type'));
            }

            $this->renamePermissions();

            return;
        }

        if (! Schema::hasTable('leads')) {
            throw new RuntimeException('Cannot rename leads to data because neither table exists.');
        }

        if ($mysql) {
            Schema::table('leads', function (Blueprint $table): void {
                $table->dropForeign('leads_owner_id_foreign');
                $table->dropForeign('leads_city_id_foreign');
                $table->dropForeign('leads_industry_id_foreign');
            });
        }

        Schema::rename('leads', 'data');

        Schema::table('data', function (Blueprint $table): void {
            $table->renameColumn('lead_month', 'data_month');
            $table->renameColumn('lead_type', 'data_type');
        });

        if ($mysql) {
            foreach ([
                'leads_business_number_normalized_index' => 'data_business_number_normalized_index',
                'leads_city_id_foreign' => 'data_city_id_index',
                'leads_industry_id_foreign' => 'data_industry_id_index',
                'leads_lead_month_index' => 'data_data_month_index',
                'leads_owner_id_created_at_index' => 'data_owner_id_created_at_index',
                'leads_owner_id_foreign' => 'data_owner_id_index',
                'leads_owner_id_lead_month_index' => 'data_owner_id_data_month_index',
                'leads_phone_number_normalized_index' => 'data_phone_number_normalized_index',
            ] as $oldIndex => $newIndex) {
                $this->renameIndexIfExists('data', $oldIndex, $newIndex);
            }

            Schema::table('data', function (Blueprint $table): void {
                $table->foreign('owner_id', 'data_owner_id_foreign')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
                $table->foreign('city_id', 'data_city_id_foreign')
                    ->references('id')
                    ->on('cities')
                    ->restrictOnDelete();
                $table->foreign('industry_id', 'data_industry_id_foreign')
                    ->references('id')
                    ->on('industries')
                    ->restrictOnDelete();
            });
        }

        $this->renamePermissions();
    }

    public function down(): void
    {
        $mysql = DB::connection()->getDriverName() === 'mysql';

        if ($mysql) {
            Schema::table('data', function (Blueprint $table): void {
                $table->dropForeign('data_owner_id_foreign');
                $table->dropForeign('data_city_id_foreign');
                $table->dropForeign('data_industry_id_foreign');
            });

            foreach ([
                'data_business_number_normalized_index' => 'leads_business_number_normalized_index',
                'data_city_id_index' => 'leads_city_id_foreign',
                'data_industry_id_index' => 'leads_industry_id_foreign',
                'data_data_month_index' => 'leads_lead_month_index',
                'data_owner_id_created_at_index' => 'leads_owner_id_created_at_index',
                'data_owner_id_index' => 'leads_owner_id_foreign',
                'data_owner_id_data_month_index' => 'leads_owner_id_lead_month_index',
                'data_phone_number_normalized_index' => 'leads_phone_number_normalized_index',
            ] as $oldIndex => $newIndex) {
                $this->renameIndexIfExists('data', $oldIndex, $newIndex);
            }
        }

        Schema::table('data', function (Blueprint $table): void {
            $table->renameColumn('data_month', 'lead_month');
            $table->renameColumn('data_type', 'lead_type');
        });

        Schema::rename('data', 'leads');

        if ($mysql) {
            Schema::table('leads', function (Blueprint $table): void {
                $table->foreign('owner_id', 'leads_owner_id_foreign')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
                $table->foreign('city_id', 'leads_city_id_foreign')
                    ->references('id')
                    ->on('cities')
                    ->restrictOnDelete();
                $table->foreign('industry_id', 'leads_industry_id_foreign')
                    ->references('id')
                    ->on('industries')
                    ->restrictOnDelete();
            });
        }

        DB::table('permissions')->where('slug', 'data')->update([
            'name' => 'Leads',
            'slug' => 'leads',
        ]);
        DB::table('permissions')->where('slug', 'imports')->update(['name' => 'Lead Imports']);
        DB::table('permissions')->where('slug', 'distribution')->update(['name' => 'Lead Distribution']);
    }

    private function renameIndexIfExists(string $table, string $from, string $to): void
    {
        if (Schema::hasIndex($table, $from)) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->renameIndex($from, $to));
        }
    }

    private function renamePermissions(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')->where('slug', 'leads')->update([
            'name' => 'Data',
            'slug' => 'data',
        ]);
        DB::table('permissions')->where('slug', 'imports')->update(['name' => 'Data Imports']);
        DB::table('permissions')->where('slug', 'distribution')->update(['name' => 'Data Distribution']);
    }
};
