<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tagihan extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'nominal' => 'float',
        ];
    }

    public function wajibRetribusi()
    {
        return $this->belongsTo(WajibRetribusi::class, 'wajib_retribusi_id');
    }

    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class, 'tagihan_id')
            ->where('status_pembayaran', 'valid')
            ->latestOfMany();
    }

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class, 'tagihan_id');
    }

    public function midtransTransactions()
    {
        return $this->hasMany(MidtransTransaction::class, 'tagihan_id');
    }
}
