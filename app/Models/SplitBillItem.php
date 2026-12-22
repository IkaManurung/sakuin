<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SplitBillItem extends Model
{
    protected $fillable = [
        'split_bill_id',
        'split_member_id',
        'item_name',
        'base_price',
        'proportional_extra',
        'proportional_discount',
        'final_share',
        'is_paid',
        'paid_at',
        'proof_image',
    ];

    protected function casts(): array
    {
        return [
            'is_paid' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(SplitBill::class, 'split_bill_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(SplitMember::class, 'split_member_id');
    }
}