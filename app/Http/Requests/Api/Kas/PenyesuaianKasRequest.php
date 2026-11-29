<?php

namespace App\Http\Requests\Api\Kas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenyesuaianKasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_transaksi' => ['nullable', 'date'],
            'jenis_arus' => ['required', 'string', Rule::in(['Masuk', 'Keluar'])],
            'nominal' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'alasan' => ['required', 'string', 'max:500'],
            'referensi_id' => ['nullable', 'integer'],
        ];
    }
}
