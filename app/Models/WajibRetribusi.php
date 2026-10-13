<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WajibRetribusi extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($wr) {
            if (empty($wr->qr_code)) {
                $wr->qr_code = 'QR-' . ($wr->kode ?: 'WR-' . uniqid());
            }
        });
    }

    public function getQrCodeAttribute($value)
    {
        return $value ?: ('QR-' . ($this->kode ?: 'WR-' . $this->id));
    }

    public function pengajuan()
    {
        return $this->belongsTo(PengajuanWajibRetribusi::class, 'pengajuan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function kecamatan()
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function desa()
    {
        return $this->belongsTo(Desa::class);
    }

    public function jenisRetribusi()
    {
        return $this->belongsTo(JenisRetribusi::class);
    }

    public function tagihans()
    {
        return $this->hasMany(Tagihan::class, 'wajib_retribusi_id');
    }

    public function kunjungan()
    {
        return $this->hasMany(KunjunganPenagihan::class, 'wajib_retribusi_id');
    }

    public function tps()
    {
        return $this->belongsTo(Tps::class, 'tps_id');
    }

    public function pengambilanSampahs()
    {
        return $this->hasMany(PengambilanSampah::class, 'wajib_retribusi_id');
    }

    public function getEffectiveLatitude(): ?float
    {
        if (!is_null($this->latitude) && is_numeric($this->latitude)) {
            return (float) $this->latitude;
        }
        if (!is_null($this->lat) && is_numeric($this->lat)) {
            return (float) $this->lat;
        }
        return null;
    }

    public function getEffectiveLongitude(): ?float
    {
        if (!is_null($this->longitude) && is_numeric($this->longitude)) {
            return (float) $this->longitude;
        }
        if (!is_null($this->lokasi_long) && is_numeric($this->lokasi_long)) {
            return (float) $this->lokasi_long;
        }
        return null;
    }
}
