<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanaTabunganNasabah extends Model
{
    protected $table = 'dana_tabungan_nasabahs';

    protected $fillable = ['total_dana'];

    protected function casts(): array
    {
        return ['total_dana' => 'decimal:2'];
    }
}
