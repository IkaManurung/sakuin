<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomeSchedule extends Model
{
    protected $fillable = [
        'user_id',
        'source_envelope_id',
        'target_envelope_id',
        'title',
        'total_amount',
        'monthly_payout',
        'months_total',
        'months_released',
        'next_release_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'monthly_payout' => 'integer',
            'next_release_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceEnvelope(): BelongsTo
    {
        return $this->belongsTo(Envelope::class, 'source_envelope_id');
    }

    public function targetEnvelope(): BelongsTo
    {
        return $this->belongsTo(Envelope::class, 'target_envelope_id');
    }
}