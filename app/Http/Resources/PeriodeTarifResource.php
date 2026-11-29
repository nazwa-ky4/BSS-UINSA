<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodeTarifResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'periode_id' => $this->periode_id,
            'sandi_id' => $this->sandi_id,
            'total_berat_sandi_kg' => (string) $this->total_berat_sandi_kg,
            'harga_acuan_periode' => (string) $this->harga_acuan_periode,
            'tarif_margin_per_kg' => $this->tarif_margin_per_kg !== null ? (string) $this->tarif_margin_per_kg : null,
            'harga_fix_per_kg' => $this->harga_fix_per_kg !== null ? (string) $this->harga_fix_per_kg : null,
            'sandi' => $this->whenLoaded('sandi', fn () => new SandiResource($this->sandi)),
        ];
    }
}
