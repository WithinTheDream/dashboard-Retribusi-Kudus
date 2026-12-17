<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BroadcastNotification extends Model
{
    protected $fillable = [
        'judul',
        'pesan',
        'target_tipe',
        'target_nilai',
        'total_target',
        'total_perangkat_aktif',
        'total_terkirim',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_target' => 'integer',
            'total_perangkat_aktif' => 'integer',
            'total_terkirim' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
