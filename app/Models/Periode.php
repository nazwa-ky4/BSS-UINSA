<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Periode extends Model
{
    protected $table = 'periodes';

    protected $fillable = [
        'nama',
        'tanggal_mulai',
        'tanggal_cutoff',
        'total_berat',
        'jumlah_setoran',
        'total_nota',
        'bukti_nota',
        'total_selisih',
        'status',
        'tanggal_terbentuk',
        'tanggal_final',
        'pengesah_id',
    ];

    protected function casts(): array
    {
        return [
            'total_berat' => 'decimal:3',
            'total_nota' => 'decimal:2',
            'total_selisih' => 'decimal:3',
            'tanggal_mulai' => 'date',
            'tanggal_cutoff' => 'date',
            'tanggal_terbentuk' => 'datetime',
            'tanggal_final' => 'datetime',
        ];
    }

    // ===== Relationships =====

    public function setorans()
    {
        return $this->hasMany(Setoran::class);
    }

    public function tarifSandis()
    {
        return $this->hasMany(PeriodeTarifSandi::class);
    }

    public function pengesah()
    {
        return $this->belongsTo(User::class, 'pengesah_id');
    }

    // ===== Scopes =====

    public function scopeBerjalan($query)
    {
        return $query->where('status', 'Berjalan');
    }

    public function scopeFinal($query)
    {
        return $query->where('status', 'Final');
    }

    // ===== Helpers =====

    public function isFinal(): bool
    {
        return $this->status === 'Final';
    }

    public function semuaTarifSudahDiisi(): bool
    {
        return $this->tarifSandis()
            ->whereNull('tarif_margin_per_kg')
            ->doesntExist();
    }

    public function semuaTarifValid(): bool
    {
        return $this->tarifSandis()
            ->where(function ($q) {
                $q->whereNull('tarif_margin_per_kg')
                  ->orWhere('tarif_margin_per_kg', '<', 0)
                  ->orWhereRaw('tarif_margin_per_kg > harga_acuan_periode');
            })
            ->doesntExist();
    }

    /**
     * Generate nama periode otomatis (mis. "Juni I 2025")
     */
    public static function generateNama(): string
    {
        $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $m = (int) date('n');
        $y = date('Y');
        $monthName = $bulan[$m - 1];

        // Cek sudah ada berapa periode di bulan ini
        $count = static::where('nama', 'like', "$monthName % $y")->count();
        $roman = $count % 2 === 0 ? 'I' : 'II';

        return "$monthName $roman $y";
    }
}
