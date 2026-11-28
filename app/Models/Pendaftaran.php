<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    protected $table = 'pendaftarans';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'no_hp',
        'nim_nip',
        'alamat',
        'kategori',
        'metode_pembayaran',
        'bukti_pembayaran',
        'password_hash',
        'status',
        'alasan_penolakan',
        'diverifikasi_oleh',
        'diverifikasi_at',
    ];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }
}
