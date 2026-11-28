<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodePengepulan extends Model
{
    protected $table = 'periode_pengepulan';

    public $timestamps = false;

    protected $fillable = [
        'kode_periode',
        'tanggal_mulai',
        'tanggal_terbentuk',
        'tanggal_final',
        'total_berat_kg',
        'total_nilai_kotor',
        'total_hak_nasabah',
        'total_margin_bss',
        'status',
        'difinalisasi_oleh',
        'created_at',
    ];

    protected $casts = [
        'tanggal_mulai' => 'datetime',
        'tanggal_terbentuk' => 'datetime',
        'tanggal_final' => 'datetime',
        'total_berat_kg' => 'decimal:3',
        'total_nilai_kotor' => 'decimal:2',
        'total_hak_nasabah' => 'decimal:2',
        'total_margin_bss' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function tarifSandis()
    {
        return $this->hasMany(PeriodeTarifSandi::class, 'periode_id');
    }

    public function setorans()
    {
        return $this->hasMany(SetoranSampah::class, 'periode_id');
    }

    public function difinalisasiOleh()
    {
        return $this->belongsTo(User::class, 'difinalisasi_oleh');
    }
}
