<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class City extends Model
{
    protected $fillable = ['state_id', 'name'];

    protected static function booted(): void
    {
        static::creating(function (City $city): void {
            $city->code ??= static::nextCode($city->name);
        });

        static::updating(function (City $city): void {
            if ($city->isDirty('code')) {
                $city->code = $city->getOriginal('code');
            }
        });
    }

    private static function nextCode(string $name): string
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper(Str::ascii($name))) ?? '';
        $first = substr($letters, 0, 1);
        $remaining = substr($letters, 1);
        $consonants = preg_replace('/[AEIOU]/', '', $remaining) ?? '';
        $vowels = preg_replace('/[^AEIOU]/', '', $remaining) ?? '';
        $stem = substr(($first ?: 'C').$consonants.$vowels.'XXX', 0, 3);
        $existingCodes = (int) static::query()->where('code', 'like', $stem.'%')->count();
        $code = $stem.($existingCodes > 0 ? $existingCodes + 1 : '');

        return $code;
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function data(): HasMany
    {
        return $this->hasMany(Data::class);
    }
}
