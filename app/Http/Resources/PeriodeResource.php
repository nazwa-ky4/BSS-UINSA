<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_periode' => $this->kode_periode,
            'tanggal_mulai' => $this->tanggal_mulai?->toIso8601String(),
            'tanggal_terbentuk' => $this->tanggal_terbentuk?->toIso8601String(),
            'tanggal_final' => $this->tanggal_final?->toIso8601String(),
            'total_berat_kg' => (string) $this->total_berat_kg,
            'total_nilai_kotor' => (string) $this->total_nilai_kotor,
            'total_hak_nasabah' => (string) $this->total_hak_nasabah,
            'total_margin_bss' => (string) $this->total_margin_bss,
            'status' => $this->status,
            'difinalisasi_oleh' => $this->difinalisasi_oleh,
            'tarif_sandis' => PeriodeTarifResource::collection($this->whenLoaded('tarifSandis')),
        ];
    }
}
