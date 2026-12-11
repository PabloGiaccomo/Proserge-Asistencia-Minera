<?php

namespace App\Modules\Epps\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EppKardexFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'personal_id' => ['required', 'uuid', 'exists:personal,id'],
            'mina_id' => ['nullable', 'string', Rule::when($this->input('mina_id') !== 'sin_mina', ['uuid', 'exists:minas,id'])],
            'fecha_desde' => ['nullable', 'required_with:fecha_hasta', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'required_with:fecha_desde', 'date_format:Y-m-d', 'after_or_equal:fecha_desde'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:2147483647'],
            'per_page' => ['sometimes', 'integer', 'in:20,50,100'],
        ];
    }
}
