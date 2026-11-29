<?php

namespace App\Http\Requests\Api\Sandi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSandiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'kode' => ['sometimes', 'required', 'string', 'max:10', Rule::unique('sandi_sampah', 'kode')->ignore($id)],
            'jenis' => ['sometimes', 'required', 'string', 'max:50'],
            'kategori' => ['sometimes', 'required', 'string', 'max:100'],
            'harga_acuan' => ['sometimes', 'required', 'regex:/^\d+(\.\d{1,2})?$/'],
        ];
    }
}
