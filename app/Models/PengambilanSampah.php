<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengambilanSampah extends Model
{
    use HasFactory;

    protected $table = 'pengambilan_sampahs';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_ambil' => 'date',
    ];

    public function tps(): BelongsTo
    {
        return $this->belongsTo(Tps::class, 'tps_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function wajibRetribusi(): BelongsTo
    {
        return $this->belongsTo(WajibRetribusi::class, 'wajib_retribusi_id');
    }
}

