<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $table = 'notification_preferences';

    protected $fillable = [
        'user_id',
        'notif_tagihan',
        'notif_status',
        'notif_pembayaran',
        'notif_pengambilan',
    ];

    protected function casts(): array
    {
        return [
            'notif_tagihan' => 'boolean',
            'notif_status' => 'boolean',
            'notif_pembayaran' => 'boolean',
            'notif_pengambilan' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
