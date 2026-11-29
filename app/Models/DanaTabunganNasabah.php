<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanaTabunganNasabah extends Model
{
    public const CREATED_AT = null;

    protected $table = 'dana_tabungan_nasabah';

    protected $fillable = ['total_dana', 'updated_at'];

    protected function casts(): array
    {
        return [
            'total_dana' => 'decimal:2',
            'updated_at' => 'datetime',
        ];
    }
}
