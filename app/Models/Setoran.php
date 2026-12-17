<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setoran extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal_setor' => 'date',
            'waktu_verifikasi' => 'datetime',
            'total_setoran' => 'float',
        ];
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bendahara()
    {
        return $this->belongsTo(User::class, 'bendahara_id');
    }

    public function details()
    {
        return $this->hasMany(SetoranDetail::class, 'setoran_id');
    }
}
