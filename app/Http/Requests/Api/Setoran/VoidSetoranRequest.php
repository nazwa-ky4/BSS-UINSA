<?php

namespace App\Http\Requests\Api\Setoran;

use Illuminate\Foundation\Http\FormRequest;

class VoidSetoranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alasan_void' => ['required', 'string', 'max:500'],
        ];
    }
}
