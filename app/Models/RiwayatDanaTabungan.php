<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatDanaTabungan extends Model
{
    protected $table = 'riwayat_dana_tabungans';

    protected $fillable = [
        'jenis',
        'nominal',
        'keterangan',
        'referensi',
        'nasabah_id',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
        ];
    }

    public function nasabah()
    {
        return $this->belongsTo(User::class, 'nasabah_id');
    }
}
