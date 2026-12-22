<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SplitBill extends Model
{
    protected $fillable = [
        'user_id',
        'split_group_id',
        'paid_by_member_id',
        'public_token',
        'title',
        'subtotal',
        'tax_amount',
        'service_fee',
        'delivery_fee',
        'discount_amount',
        'grand_total',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(SplitGroup::class, 'split_group_id');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(SplitMember::class, 'paid_by_member_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SplitBillItem::class);
    }
}