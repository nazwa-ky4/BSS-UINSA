<?php

namespace App\Http\Requests\Api\Koreksi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKoreksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) config('bss.upload.max_kb', 2048);
        $mimes = implode(',', config('bss.upload.allowed_mimes', ['jpg', 'jpeg', 'png', 'pdf']));

        return [
            'nasabah_id' => ['required', 'integer', 'exists:nasabah,id'],
            'setoran_asal_id' => ['nullable', 'integer', 'exists:setoran_sampah,id'],
            'periode_asal_id' => ['nullable', 'integer', 'exists:periode_pengepulan,id'],
            'jenis_koreksi' => ['required', 'string', Rule::in(['Penambahan', 'Pengurangan', 'Pembatalan Koreksi'])],
            'nominal_selisih' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'alasan' => ['required', 'string', 'max:500'],
            'bukti_pendukung' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
        ];
    }
}
