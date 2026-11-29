<?php

namespace App\Http\Requests\Api\Kas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_transaksi' => ['sometimes', 'required', 'date'],
            'jenis_arus' => ['sometimes', 'required', 'string', Rule::in(['Masuk', 'Keluar'])],
            'kategori_kas' => ['sometimes', 'required', 'string', 'max:30'],
            'nominal' => ['sometimes', 'required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'keterangan' => ['sometimes', 'required', 'string', 'max:500'],
        ];
    }
}
