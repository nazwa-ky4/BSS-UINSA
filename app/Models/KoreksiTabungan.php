<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KoreksiTabungan extends Model
{
    protected $table = 'koreksi_tabungan';

    public $timestamps = false;

    protected $fillable = [
        'nasabah_id',
        'setoran_asal_id',
        'periode_asal_id',
        'jenis_koreksi',
        'nominal_selisih',
        'alasan',
        'bukti_pendukung_path',
        'dibuat_oleh',
        'created_at',
    ];

    protected $casts = [
        'nominal_selisih' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function nasabah()
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }

    public function setoranAsal()
    {
        return $this->belongsTo(SetoranSampah::class, 'setoran_asal_id');
    }

    public function periodeAsal()
    {
        return $this->belongsTo(PeriodePengepulan::class, 'periode_asal_id');
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
