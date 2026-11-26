<?php

namespace App\Http\Requests\Masters;

use Illuminate\Foundation\Http\FormRequest;

class StoreDesignationRoundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'round_name' => ['required', 'string', 'max:120'],
            'round_order' => ['required', 'integer', 'min:1', 'max:255'],
            'is_deciding' => ['sometimes', 'boolean'],
            'is_ceo_final' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
