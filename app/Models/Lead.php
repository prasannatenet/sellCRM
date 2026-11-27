<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    protected $fillable = [
        'owner_id',
        'industry_id',
        'lead_month',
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
        'email',
        'lead_type',
        'meeting_start_date',
        'meeting_due_date',
        'notes',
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
            'meeting_start_date' => 'date',
            'meeting_due_date' => 'date',
            'lead_month' => 'date',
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
