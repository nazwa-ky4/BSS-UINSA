<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'aksi',
        'nama_tabel',
        'record_id',
        'data_sebelum',
        'data_sesudah',
        'alasan',
        'created_at',
    ];

    protected $casts = [
        'data_sebelum' => 'array',
        'data_sesudah' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function catat(
        ?User $user,
        string $aksi,
        string $namaTabel,
        ?int $recordId = null,
        mixed $dataSebelum = null,
        mixed $dataSesudah = null,
        ?string $alasan = null
    ): static {
        return static::create([
            'user_id'      => $user?->id,
            'aksi'         => $aksi,
            'nama_tabel'   => $namaTabel,
            'record_id'    => $recordId,
            'data_sebelum' => $dataSebelum,
            'data_sesudah' => $dataSesudah,
            'alasan'       => $alasan,
            'created_at'   => now(),
        ]);
    }
}
