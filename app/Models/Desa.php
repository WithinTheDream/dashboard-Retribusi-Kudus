<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Desa extends Model
{
    protected $fillable = [
        'kec_id',
        'desa',
    ];

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kec_id');
    }

    public function wajibRetribusi(): HasMany
    {
        return $this->hasMany(WajibRetribusi::class);
    }

    public function pengajuans(): HasMany
    {
        return $this->hasMany(PengajuanWajibRetribusi::class, 'desa_id');
    }

    public function tps(): HasMany
    {
        return $this->hasMany(Tps::class, 'desa_id');
    }

    public function penugasanWilayahs(): HasMany
    {
        return $this->hasMany(PenugasanWilayah::class, 'desa_id');
    }
}
