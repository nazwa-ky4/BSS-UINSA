<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasBss extends Model
{
    protected $table = 'kas_bss';

    public $timestamps = false;

    protected $fillable = [
        'tanggal_transaksi',
        'jenis_arus',
        'kategori_kas',
        'nominal',
        'saldo_berjalan',
        'keterangan',
        'referensi_tipe',
        'referensi_id',
        'is_locked',
        'dicatat_oleh',
        'created_at',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'date',
        'nominal' => 'decimal:2',
        'saldo_berjalan' => 'decimal:2',
        'is_locked' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function dicatatOleh()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public static function hitungSaldo(): float
    {
        $last = static::orderByDesc('id')->first();
        if ($last) {
            return (float) $last->saldo_berjalan;
        }
        $masuk = static::where('jenis_arus', 'Pemasukan')->sum('nominal');
        $keluar = static::where('jenis_arus', 'Pengeluaran')->sum('nominal');
        return (float) $masuk - (float) $keluar;
    }
}
