<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_lengkap' => $this->nama_lengkap,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'role' => $this->role,
            'status_akun' => $this->status_akun,
            'last_activity_at' => $this->last_activity_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'nasabah' => $this->whenLoaded('nasabah', function () {
                return [
                    'id' => $this->nasabah->id,
                    'no_rekening' => $this->nasabah->no_rekening,
                    'nim_nip_identitas' => $this->nasabah->nim_nip_identitas,
                    'kategori' => $this->nasabah->kategori,
                    'tanggal_bergabung' => $this->nasabah->tanggal_bergabung?->toDateString(),
                ];
            }),
        ];
    }
}
