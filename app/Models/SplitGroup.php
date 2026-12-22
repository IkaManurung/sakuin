<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SplitGroup extends Model
{
    protected $fillable = ['user_id', 'name', 'invite_token'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(SplitMember::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(SplitBill::class);
    }
}