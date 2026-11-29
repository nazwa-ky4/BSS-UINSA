<?php

namespace App\Http\Requests\Api\Pencairan;

use Illuminate\Foundation\Http\FormRequest;

class LookupKodePencairanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode_verifikasi' => ['required', 'string', 'size:12'],
        ];
    }
}
