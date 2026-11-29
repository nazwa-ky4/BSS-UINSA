<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanPencairan extends Model
{
    protected $table = 'pengajuan_pencairan';

    public $timestamps = false;

    protected $fillable = [
        'no_pengajuan',
        'nasabah_id',
        'nominal',
        'metode_pencairan',
        'tujuan_transfer',
        'status',
        'kode_verifikasi',
        'alasan_penolakan',
        'diproses_oleh',
        'disetujui_at',
        'selesai_at',
        'created_at',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'disetujui_at' => 'datetime',
        'selesai_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function nasabah()
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }

    public function diprosesOleh()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public static function generateNoPengajuan(): string
    {
        $lastId = (int) static::max('id');
        return sprintf('PC-%04d', $lastId + 1);
    }

    public static function generateKodeVerifikasi(): string
    {
        do {
            $kode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::where('kode_verifikasi', $kode)->exists());

        return $kode;
    }
}
