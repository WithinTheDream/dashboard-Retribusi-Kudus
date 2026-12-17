<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarif extends Model
{
    protected $fillable = [
        'jenis_retribusi_id',
        'nominal',
        'satuan',
        'periode',
        'is_aktif',
    ];

    protected $casts = [
        'nominal' => 'float',
        'periode' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function jenisRetribusi(): BelongsTo
    {
        return $this->belongsTo(JenisRetribusi::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public static function resolveActiveTarif(int $jenisRetribusiId, ?int $tahun = null): ?self
    {
        $tahun = $tahun ?? (int) date('Y');

        // 1. Prioritaskan tarif aktif dengan periode tepat sama dengan tahun tagihan
        $exact = self::where('jenis_retribusi_id', $jenisRetribusiId)
            ->where('is_aktif', true)
            ->where('periode', $tahun)
            ->latest('id')
            ->first();

        if ($exact) {
            return $exact;
        }

        // 2. Jika tidak ada untuk tahun tersebut, ambil tarif aktif periode terbaru <= tahun tagihan
        return self::where('jenis_retribusi_id', $jenisRetribusiId)
            ->where('is_aktif', true)
            ->where('periode', '<=', $tahun)
            ->orderByDesc('periode')
            ->latest('id')
            ->first();
    }
}
