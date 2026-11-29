<?php

namespace App\Http\Requests\Api\Kas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_transaksi' => ['required', 'date'],
            'jenis_arus' => ['required', 'string', Rule::in(['Masuk', 'Keluar'])],
            'kategori_kas' => ['required', 'string', 'max:30'],
            'nominal' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'keterangan' => ['required', 'string', 'max:500'],
            'referensi_tipe' => ['nullable', 'string', 'max:40'],
            'referensi_id' => ['nullable', 'integer'],
        ];
    }
}
