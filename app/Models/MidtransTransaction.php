<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MidtransTransaction extends Model
{
    protected $table = 'midtrans_transactions';

    protected $fillable = [
        'order_id',
        'tagihan_id',
        'user_id',
        'pembayaran_id',
        'gross_amount',
        'snap_token',
        'redirect_url',
        'payment_type',
        'transaction_id',
        'transaction_status',
        'fraud_status',
        'status_code',
        'signature_verified',
        'paid_at',
        'expired_at',
        'raw_notification',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'float',
            'signature_verified' => 'boolean',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
            'raw_notification' => 'array',
        ];
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }
}
