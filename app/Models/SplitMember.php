<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SplitMember extends Model
{
    protected $fillable = ['split_group_id', 'name', 'contact_wa', 'is_owner'];

    protected function casts(): array
    {
        return ['is_owner' => 'boolean'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(SplitGroup::class, 'split_group_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SplitBillItem::class);
    }
}