<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CryptoTransaction extends Model
{
    protected $fillable = [
        'crypto_wallet_id',
        'direction',
        'type',
        'amount',
        'status',
        'risk_flag',
        'external_id',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'string',
            'meta' => 'array',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(CryptoWallet::class, 'crypto_wallet_id');
    }
}