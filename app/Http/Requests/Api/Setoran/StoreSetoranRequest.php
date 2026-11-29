<?php

namespace App\Http\Requests\Api\Setoran;

use Illuminate\Foundation\Http\FormRequest;

class StoreSetoranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nasabah_id' => ['required', 'integer', 'exists:nasabah,id'],
            'sandi_id' => ['required', 'integer', 'exists:sandi_sampah,id'],
            'berat_kg' => [
                'required',
                'regex:/^\d+(\.\d{1,3})?$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'berat_kg.regex' => 'Berat harus berupa angka positif dengan maksimal 3 angka di belakang koma.',
        ];
    }
}
