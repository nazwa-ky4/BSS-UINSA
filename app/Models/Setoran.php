<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setoran extends Model
{
    protected $table = 'setorans';

    protected $fillable = [
        'kode_nota',
        'nasabah_id',
        'petugas_id',
        'periode_id',
        'sandi_id',
        'berat',
        'harga_acuan_snapshot',
        'estimasi_nilai',
        'nilai_fix',
        'status',
        'donasi',
        'alasan_void',
        'void_at',
        'void_oleh',
    ];

    protected function casts(): array
    {
        return [
            'berat' => 'decimal:3',
            'harga_acuan_snapshot' => 'decimal:2',
            'estimasi_nilai' => 'decimal:2',
            'nilai_fix' => 'decimal:2',
            'donasi' => 'boolean',
            'void_at' => 'datetime',
        ];
    }

    // ===== Relationships =====

    public function nasabah()
    {
        return $this->belongsTo(User::class, 'nasabah_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function periode()
    {
        return $this->belongsTo(Periode::class);
    }

    public function sandi()
    {
        return $this->belongsTo(Sandi::class);
    }

    public function voidOleh()
    {
        return $this->belongsTo(User::class, 'void_oleh');
    }

    // ===== Scopes =====

    public function scopeAktif($query)
    {
        return $query->where('status', '!=', 'Void');
    }

    public function scopeTerkunci($query)
    {
        return $query->whereIn('status', ['Terkunci', 'Sudah Dikepulkan']);
    }

    // ===== Helpers =====

    public function bisaDiVoid(): bool
    {
        return $this->status === 'Tercatat';
    }

    /**
     * Generate kode nota unik: ST-{YYMMDD}{SEQ3}
     */
    public static function generateKodeNota(): string
    {
        $prefix = 'ST-' . date('ymd');
        $count = static::where('kode_nota', 'like', $prefix . '%')->count();
        return $prefix . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }
}
