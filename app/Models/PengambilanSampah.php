<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengambilanSampah extends Model
{
    use HasFactory;

    protected $table = 'pengambilan_sampahs';

    protected $fillable = [
        'tipe_target',
        'target_key',
        'wajib_retribusi_id',
        'tps_id',
        'petugas_id',
        'tanggal_pengambilan',
        'waktu_pengambilan',
        'volume_sampah',
        'catatan',
        'metode_verifikasi',
        'foto_bukti',
        'status_pengambilan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengambilan' => 'date',
            'waktu_pengambilan' => 'datetime',
        ];
    }

    public function wajibRetribusi(): BelongsTo
    {
        return $this->belongsTo(WajibRetribusi::class, 'wajib_retribusi_id');
    }

    public function tps(): BelongsTo
    {
        return $this->belongsTo(Tps::class, 'tps_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
