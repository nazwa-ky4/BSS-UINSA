<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogImporKeanggotaan extends Model
{
    protected $table = 'log_impor_keanggotaan';

    public $timestamps = false;

    protected $fillable = [
        'nama_file',
        'total_baris',
        'berhasil_disimpan',
        'gagal_duplikat',
        'ringkasan_error',
        'diimpor_oleh',
        'created_at',
    ];

    protected $casts = [
        'ringkasan_error' => 'array',
        'created_at' => 'datetime',
    ];

    public function diimporOleh()
    {
        return $this->belongsTo(User::class, 'diimpor_oleh');
    }
}
