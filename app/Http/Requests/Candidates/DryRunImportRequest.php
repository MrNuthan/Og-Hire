<?php

namespace App\Http\Requests\Candidates;

use Illuminate\Foundation\Http\FormRequest;

class DryRunImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file_name' => ['sometimes', 'string', 'max:255'],
            'country_code' => ['nullable', 'string', 'max:8'],
            'rows' => ['required', 'array', 'min:1', 'max:2000'],
            'rows.*.name' => ['nullable', 'string', 'max:160'],
            'rows.*.phone' => ['nullable', 'string', 'max:32'],
            'rows.*.mobile' => ['nullable', 'string', 'max:32'],
            'rows.*.designation' => ['nullable', 'string', 'max:120'],
            'rows.*.email' => ['nullable', 'string', 'max:150'],
            'rows.*.city' => ['nullable', 'string', 'max:100'],
            'rows.*.country_code' => ['nullable', 'string', 'max:8'],
        ];
    }
}
