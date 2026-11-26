<?php

namespace App\Http\Requests\Masters;

use Illuminate\Foundation\Http\FormRequest;

class SyncDesignationCriteriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'criteria' => ['required', 'array'],
            'criteria.*.id' => ['nullable', 'integer'],
            'criteria.*.criterion' => ['required', 'string', 'max:160'],
            'criteria.*.description' => ['nullable', 'string', 'max:2000'],
            'criteria.*.weight' => ['required', 'integer', 'min:1', 'max:100'],
            'criteria.*.sort_order' => ['sometimes', 'integer', 'min:1', 'max:65535'],
            'criteria.*.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
