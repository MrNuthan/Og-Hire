<?php

namespace App\Http\Requests\Offers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['Approved', 'Rejected'])],
            'notes' => ['nullable', 'string', 'max:3000'],
            'decision_notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
