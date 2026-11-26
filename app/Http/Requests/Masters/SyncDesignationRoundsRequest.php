<?php

namespace App\Http\Requests\Masters;

use Illuminate\Foundation\Http\FormRequest;

class SyncDesignationRoundsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rounds' => ['required', 'array'],
            'rounds.*.id' => ['nullable', 'integer'],
            'rounds.*.round_name' => ['required', 'string', 'max:120'],
            'rounds.*.round_order' => ['required', 'integer', 'min:1', 'max:255'],
            'rounds.*.is_deciding' => ['sometimes', 'boolean'],
            'rounds.*.is_ceo_final' => ['sometimes', 'boolean'],
            'rounds.*.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
