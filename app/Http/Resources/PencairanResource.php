<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PencairanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'no_pengajuan' => $this->no_pengajuan,
            'nasabah_id' => $this->nasabah_id,
            'nominal' => (string) $this->nominal,
            'metode_pencairan' => $this->metode_pencairan,
            'tujuan_transfer' => $this->tujuan_transfer,
            'status' => $this->status,
            'kode_verifikasi' => in_array($this->status, ['Disetujui', 'Selesai'], true) ? $this->kode_verifikasi : null,
            'alasan_penolakan' => $this->alasan_penolakan,
            'disetujui_at' => $this->disetujui_at?->toIso8601String(),
            'selesai_at' => $this->selesai_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'nasabah' => $this->whenLoaded('nasabah', fn () => [
                'id' => $this->nasabah->id,
                'no_rekening' => $this->nasabah->no_rekening,
                'nim_nip_identitas' => $this->nasabah->nim_nip_identitas,
                'nama_lengkap' => $this->nasabah->user?->nama_lengkap,
            ]),
        ];
    }
}
