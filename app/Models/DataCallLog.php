<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataCallLog extends Model
{
    protected $fillable = ['data_id', 'user_id', 'phone_number', 'called_at', 'project_quotation', 'client_amount'];

    protected function casts(): array
    {
        return ['called_at' => 'datetime', 'client_amount' => 'decimal:2'];
    }

    public function data(): BelongsTo
    {
        return $this->belongsTo(Data::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
