<?php

namespace App\Http\Requests\Candidates;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'batch_id' => ['nullable', 'string', 'max:20'],
            'country_code' => ['nullable', 'string', 'max:8'],
            'rows' => ['required_without:batch_id', 'array'],
        ];
    }
}
