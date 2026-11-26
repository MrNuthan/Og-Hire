<?php

namespace App\Http\Requests\Masters;

use Illuminate\Foundation\Http\FormRequest;

class StoreDesignationCriterionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'criterion' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
