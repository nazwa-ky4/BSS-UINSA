<?php

namespace App\Http\Requests\Api\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $roles = config('bss.roles', ['nasabah', 'petugas_piket', 'bendahara', 'ketua', 'admin']);

        return [
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in($roles)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::in($roles)],
            'status_akun' => ['nullable', 'string', Rule::in(['Aktif', 'Nonaktif'])],
            'nim_nip_identitas' => ['nullable', 'string', 'max:40'],
            'kategori' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ];
    }
}
