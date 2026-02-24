<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CryptoWallet extends Model
{
    protected $fillable = [
        'user_id',
        'asset',
        'available_balance',
        'locked_balance',
    ];

    protected function casts(): array
    {
        return [
            'available_balance' => 'string',
            'locked_balance' => 'string',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CryptoTransaction::class);
    }

    public function getTotalBalanceAttribute(): string
    {
        return bcadd($this->available_balance, $this->locked_balance, 18);
    }
}