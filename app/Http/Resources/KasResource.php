<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_referensi' => $this->kode_referensi,
            'tanggal_transaksi' => $this->tanggal_transaksi?->toDateString(),
            'jenis_arus' => $this->jenis_arus,
            'kategori_kas' => $this->kategori_kas,
            'nominal' => (string) $this->nominal,
            'saldo_berjalan' => (string) $this->saldo_berjalan,
            'keterangan' => $this->keterangan,
            'referensi_tipe' => $this->referensi_tipe,
            'referensi_id' => $this->referensi_id,
            'is_locked' => (bool) $this->is_locked,
            'dicatat_oleh' => $this->dicatat_oleh,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
