<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SetoranDetail extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function setoran()
    {
        return $this->belongsTo(Setoran::class, 'setoran_id');
    }

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }
}
