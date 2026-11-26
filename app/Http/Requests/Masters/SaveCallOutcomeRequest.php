<?php

namespace App\Http\Requests\Masters;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCallOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:call_outcomes,id'],
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_]+$/'],
            'label' => ['required', 'string', 'max:120'],
            'is_connected' => ['sometimes', 'boolean'],
            'connected' => ['sometimes', 'boolean'],
            'requires_followup_date' => ['sometimes', 'boolean'],
            'followup' => ['sometimes', 'boolean'],
            'stage_action' => ['required', 'string', Rule::in(['none', 'advance', 'hold', 'reject', 'callback', 'unreachable'])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
