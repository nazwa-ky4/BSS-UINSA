<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiDanaTabungan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'mutasi_dana_tabungan';

    protected $fillable = [
        'nasabah_id',
        'jenis',
        'nominal',
        'saldo_dana_setelah',
        'referensi_tipe',
        'referensi_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'saldo_dana_setelah' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function nasabah()
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }
}
