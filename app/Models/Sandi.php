<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sandi extends Model
{
    protected $table = 'sandis';

    protected $fillable = [
        'kode',
        'jenis',
        'kategori',
        'harga_acuan',
        'aktif',
        'berlaku_mulai',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'harga_acuan' => 'decimal:2',
            'berlaku_mulai' => 'datetime',
        ];
    }

    public function setorans()
    {
        return $this->hasMany(Setoran::class);
    }

    public function tarifPeriodes()
    {
        return $this->hasMany(PeriodeTarifSandi::class);
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /**
     * Apakah sandi sudah digunakan dalam transaksi?
     * Jika ya, tidak boleh dihapus permanen.
     */
    public function digunakanDiTransaksi(): bool
    {
        return $this->setorans()->exists();
    }
}
