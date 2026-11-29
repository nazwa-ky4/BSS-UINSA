<?php

namespace App\Http\Requests\Api\Import;

use Illuminate\Foundation\Http\FormRequest;

class PreviewImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) config('bss.upload.max_kb', 2048);

        return [
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', "max:{$maxKb}"],
        ];
    }
}
