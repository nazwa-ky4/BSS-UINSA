<?php

namespace App\Http\Requests\Api\Sandi;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSandiStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
