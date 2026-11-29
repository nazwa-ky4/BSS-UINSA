<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_lengkap' => $this->nama_lengkap,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'nim_nip_identitas' => $this->nim_nip_identitas,
            'kategori' => $this->kategori,
            'alamat' => $this->alamat,
            'metode_pembayaran' => $this->metode_pembayaran,
            'status_pendaftaran' => $this->status_pendaftaran,
            'alasan_penolakan' => $this->alasan_penolakan,
            'diverifikasi_oleh' => $this->diverifikasi_oleh,
            'diverifikasi_at' => $this->diverifikasi_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'biaya_pendaftaran_info' => (int) config('bss.registration_fee', 10000),
        ];
    }
}
