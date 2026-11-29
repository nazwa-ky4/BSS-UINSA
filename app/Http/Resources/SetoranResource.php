<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SetoranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_nota' => $this->kode_nota,
            'nasabah_id' => $this->nasabah_id,
            'petugas_id' => $this->petugas_id,
            'sandi_id' => $this->sandi_id,
            'periode_id' => $this->periode_id,
            'tanggal_setor' => $this->tanggal_setor?->toIso8601String(),
            'berat_kg' => (string) $this->berat_kg,
            'harga_acuan_snapshot' => (string) $this->harga_acuan_snapshot,
            'estimasi_nilai' => (string) $this->estimasi_nilai,
            'label_estimasi' => 'Estimasi, tidak mengikat',
            'harga_fix_snapshot' => $this->harga_fix_snapshot !== null ? (string) $this->harga_fix_snapshot : null,
            'nilai_fix' => $this->nilai_fix !== null ? (string) $this->nilai_fix : null,
            'status' => $this->status,
            'alasan_void' => $this->alasan_void,
            'void_at' => $this->void_at?->toIso8601String(),
            'nasabah' => $this->whenLoaded('nasabah', fn () => [
                'id' => $this->nasabah->id,
                'no_rekening' => $this->nasabah->no_rekening,
                'nama_lengkap' => $this->nasabah->user?->nama_lengkap,
            ]),
            'sandi' => $this->whenLoaded('sandi', fn () => new SandiResource($this->sandi)),
        ];
    }
}
