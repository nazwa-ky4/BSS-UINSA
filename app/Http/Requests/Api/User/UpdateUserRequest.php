<?php

namespace App\Http\Requests\Api\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $roles = config('bss.roles', ['nasabah', 'petugas_piket', 'bendahara', 'ketua', 'admin']);
        $userId = $this->route('id');

        return [
            'nama_lengkap' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($userId)],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'role' => ['sometimes', 'required', 'string', Rule::in($roles)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::in($roles)],
        ];
    }
}
