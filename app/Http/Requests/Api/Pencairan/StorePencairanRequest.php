<?php

namespace App\Http\Requests\Api\Pencairan;

use Illuminate\Foundation\Http\FormRequest;

class StorePencairanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nominal' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'metode_pencairan' => ['nullable', 'string', 'max:30'],
            'tujuan_transfer' => ['nullable', 'string', 'max:120'],
        ];
    }
}
