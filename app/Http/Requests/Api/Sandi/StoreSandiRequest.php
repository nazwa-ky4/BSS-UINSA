<?php

namespace App\Http\Requests\Api\Sandi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSandiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:10', Rule::unique('sandi_sampah', 'kode')],
            'jenis' => ['required', 'string', 'max:50'],
            'kategori' => ['required', 'string', 'max:100'],
            'harga_acuan' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
