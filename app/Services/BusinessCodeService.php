<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BusinessCodeService
{
    public function next(?int $industryId, ?int $cityId): string
    {
        $industryKey = $industryId ?? 0;
        $cityKey = $cityId ?? 0;

        return DB::transaction(function () use ($industryId, $industryKey, $cityId, $cityKey): string {
            $now = now();
            DB::table('industry_city_code_sequences')->insertOrIgnore([
                'industry_key' => $industryKey,
                'city_key' => $cityKey,
                'last_sequence' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $counter = DB::table('industry_city_code_sequences')
                ->where('industry_key', $industryKey)
                ->where('city_key', $cityKey)
                ->lockForUpdate()
                ->first();

            $industryCode = $industryId === null ? 'GEN' : (DB::table('industries')->where('id', $industryId)->value('code') ?: 'GEN');
            $cityCode = $cityId === null ? 'UNK' : (DB::table('cities')->where('id', $cityId)->value('code') ?: 'UNK');
            $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $industryCode.(string) $cityCode)) ?: 'GENUNK';
            $sequence = (int) $counter->last_sequence;
            $code = '';

            do {
                $sequence++;
                $code = $prefix.'_'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            } while (DB::table('data')->where('business_code', $code)->exists());

            DB::table('industry_city_code_sequences')
                ->where('industry_key', $industryKey)
                ->where('city_key', $cityKey)
                ->update(['last_sequence' => $sequence, 'updated_at' => $now]);

            return $code;
        }, 3);
    }

    public function normalizedBusinessName(string $name): string
    {
        return mb_strtolower(trim($name));
    }
}
