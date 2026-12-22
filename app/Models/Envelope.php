<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Envelope extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'tag_slug',
        'type',
        'allocated_amount',
        'is_locked',
        'monthly_budget',
    ];

    protected function casts(): array
    {
        return [
            'allocated_amount' => 'integer',
            'is_locked' => 'boolean',
            'monthly_budget' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}