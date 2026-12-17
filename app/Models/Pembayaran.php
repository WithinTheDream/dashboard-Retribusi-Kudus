<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    public const STATUS_VALID = 'valid';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'waktu_bayar' => 'datetime',
            'waktu_dibatalkan' => 'datetime',
            'synced_at' => 'datetime',
            'nominal_bayar' => 'float',
            'status_sync' => 'boolean',
            'is_setor' => 'boolean',
        ];
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status_pembayaran', self::STATUS_VALID);
    }

    public function tagihan()
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function dibatalkanOleh()
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function setoranDetail()
    {
        return $this->hasOne(SetoranDetail::class, 'pembayaran_id')
            ->where('is_active', true);
    }

    public function setoranDetails()
    {
        return $this->hasMany(SetoranDetail::class, 'pembayaran_id');
    }

    public function midtransTransaction()
    {
        return $this->hasOne(MidtransTransaction::class, 'pembayaran_id');
    }
}
