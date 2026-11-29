<?php

namespace App\Http\Requests\Api\Registration;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) config('bss.upload.max_kb', 2048);
        $mimes = implode(',', config('bss.upload.allowed_mimes', ['jpg', 'jpeg', 'png', 'pdf']));

        return [
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'no_hp' => ['required', 'string', 'max:25'],
            'nim_nip_identitas' => ['required', 'string', 'max:40'],
            'kategori' => ['nullable', 'string', 'max:30'],
            'alamat' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8'],
            'confirm_password' => ['required', 'string', 'same:password'],
            'metode_pembayaran' => ['nullable', 'string', 'max:30'],
            'bukti_bayar' => ['required', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
        ];
    }
}
