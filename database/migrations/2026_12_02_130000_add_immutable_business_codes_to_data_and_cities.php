<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table): void {
            $table->string('code', 12)->nullable()->after('name');
        });

        $usedCityCodes = [];
        $cityCodeCounts = [];
        foreach (DB::table('cities')->orderBy('id')->get(['id', 'name']) as $city) {
            $letters = preg_replace('/[^A-Z]/', '', strtoupper(Str::ascii($city->name))) ?? '';
            $first = substr($letters, 0, 1);
            $remaining = substr($letters, 1);
            $consonants = preg_replace('/[AEIOU]/', '', $remaining) ?? '';
            $vowels = preg_replace('/[^AEIOU]/', '', $remaining) ?? '';
            $stem = substr(($first ?: 'C').$consonants.$vowels.'XXX', 0, 3);
            $cityCodeCounts[$stem] = ($cityCodeCounts[$stem] ?? 0) + 1;
            $code = $stem.($cityCodeCounts[$stem] > 1 ? $cityCodeCounts[$stem] : '');

            $usedCityCodes[$code] = true;
            DB::table('cities')->where('id', $city->id)->update(['code' => $code]);
        }

        Schema::table('cities', function (Blueprint $table): void {
            $table->string('code', 12)->nullable(false)->change();
            $table->unique('code', 'cities_code_unique');
        });

        Schema::table('data', function (Blueprint $table): void {
            $table->string('business_code', 64)->nullable();
        });

        Schema::create('industry_city_code_sequences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('industry_key');
            $table->unsignedBigInteger('city_key');
            $table->unsignedBigInteger('last_sequence')->default(0);
            $table->timestamps();
            $table->unique(['industry_key', 'city_key'], 'industry_city_code_seq_unique');
        });

        $industryCodes = DB::table('industries')->pluck('code', 'id');
        $cityCodes = DB::table('cities')->pluck('code', 'id');
        $sequences = [];
        $nameCounts = [];

        DB::table('data')->orderBy('id')->chunkById(500, function ($records) use (&$sequences, &$nameCounts, $industryCodes, $cityCodes): void {
            foreach ($records as $record) {
                $industryKey = (int) ($record->industry_id ?? 0);
                $cityKey = (int) ($record->city_id ?? 0);
                $sequenceKey = $industryKey.':'.$cityKey;
                $sequence = ($sequences[$sequenceKey] ?? 0) + 1;
                $sequences[$sequenceKey] = $sequence;
                $industryCode = $industryKey > 0 ? ($industryCodes[$industryKey] ?? 'GEN') : 'GEN';
                $cityCode = $cityKey > 0 ? ($cityCodes[$cityKey] ?? 'UNK') : 'UNK';
                $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $industryCode.(string) $cityCode)) ?: 'GENUNK';
                $baseCode = $prefix.'_'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
                $normalizedName = mb_strtolower(trim((string) $record->business_name));
                $nameKey = $industryKey.':'.$cityKey.':'.$normalizedName;
                $nameCounts[$nameKey] = ($nameCounts[$nameKey] ?? 0) + 1;
                $businessCode = $nameCounts[$nameKey] === 1
                    ? $baseCode
                    : $baseCode.'_D'.str_pad((string) $nameCounts[$nameKey], 2, '0', STR_PAD_LEFT);

                DB::table('data')->where('id', $record->id)->update(['business_code' => $businessCode]);
            }
        });

        $now = now();
        foreach ($sequences as $sequenceKey => $lastSequence) {
            [$industryKey, $cityKey] = array_map('intval', explode(':', $sequenceKey));
            DB::table('industry_city_code_sequences')->insert([
                'industry_key' => $industryKey,
                'city_key' => $cityKey,
                'last_sequence' => $lastSequence,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('data', function (Blueprint $table): void {
            $table->string('business_code', 64)->nullable(false)->change();
            $table->unique('business_code', 'data_business_code_unique');
            $table->string('business_name_normalized', 255)->nullable();
            $table->unsignedBigInteger('business_industry_key')->nullable();
            $table->unsignedBigInteger('business_city_key')->nullable();
        });

        $normalizedNameCounts = [];
        DB::table('data')->orderBy('id')->chunkById(500, function ($records) use (&$normalizedNameCounts): void {
            foreach ($records as $record) {
                $normalizedName = mb_strtolower(trim((string) $record->business_name));
                $scopeKey = ($record->industry_id ?? 0).':'.($record->city_id ?? 0).':'.$normalizedName;
                $normalizedNameCounts[$scopeKey] = ($normalizedNameCounts[$scopeKey] ?? 0) + 1;
                $uniqueNormalizedName = $normalizedNameCounts[$scopeKey] === 1
                    ? $normalizedName
                    : mb_substr($normalizedName, 0, 220).'#legacy-'.$record->id;
                DB::table('data')->where('id', $record->id)->update([
                    'business_name_normalized' => $uniqueNormalizedName,
                    'business_industry_key' => $record->industry_id ?? 0,
                    'business_city_key' => $record->city_id ?? 0,
                ]);
            }
        });

        Schema::table('data', function (Blueprint $table): void {
            $table->string('business_name_normalized', 255)->nullable(false)->change();
            $table->unsignedBigInteger('business_industry_key')->nullable(false)->change();
            $table->unsignedBigInteger('business_city_key')->nullable(false)->change();
            $table->unique(['business_industry_key', 'business_city_key', 'business_name_normalized'], 'data_unique_business_per_industry_city');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('industry_city_code_sequences');

        Schema::table('data', function (Blueprint $table): void {
            $table->dropUnique('data_business_code_unique');
            $table->dropUnique('data_unique_business_per_industry_city');
            $table->dropColumn('business_name_normalized');
            $table->dropColumn(['business_industry_key', 'business_city_key']);
            $table->dropColumn('business_code');
        });

        Schema::table('cities', function (Blueprint $table): void {
            $table->dropUnique('cities_code_unique');
            $table->dropColumn('code');
        });
    }
};
