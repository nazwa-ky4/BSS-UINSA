<?php

namespace App\Http\Requests\Api\Periode;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTarifMarginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tarif_margin_per_kg' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
        ];
    }
}
