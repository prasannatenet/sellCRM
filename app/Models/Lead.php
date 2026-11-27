<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    protected $fillable = [
        'owner_id',
        'industry_id',
        'business_name',
        'contact_name',
        'phone_number',
        'phone_number_normalized',
        'business_number',
        'business_number_normalized',
        'website',
        'linkedin_url',
        'facebook',
        'instagram',
        'calling_date',
        'meeting_date',
        'meeting_start',
        'meeting_end',
    ];

    protected function casts(): array
    {
        return [
            'calling_date' => 'date',
            'meeting_date' => 'date',
        ];
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
