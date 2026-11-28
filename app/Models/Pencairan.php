<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pencairan extends Model
{
    protected $table = 'pencairans';

    protected $fillable = [
        'kode_pengajuan',
        'nasabah_id',
        'nominal',
        'metode',
        'catatan',
        'status',
        'alasan_penolakan',
        'kode_verifikasi',
        'diproses_oleh',
        'diproses_at',
        'diselesaikan_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'diproses_at' => 'datetime',
            'diselesaikan_at' => 'datetime',
        ];
    }

    public function nasabah()
    {
        return $this->belongsTo(User::class, 'nasabah_id');
    }

    public function diprosesByUser()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public static function generateKode(): string
    {
        $count = static::count();
        return sprintf('PC-%04d', $count + 1);
    }

    public static function generateKodeVerifikasi(): string
    {
        do {
            $kode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::where('kode_verifikasi', $kode)->exists());

        return $kode;
    }
}
