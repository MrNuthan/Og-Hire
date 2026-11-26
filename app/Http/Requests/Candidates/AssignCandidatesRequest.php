<?php

namespace App\Http\Requests\Candidates;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignCandidatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'candidate_ids' => ['required', 'array', 'min:1', 'max:500'],
            'candidate_ids.*' => ['required'],
            'callers' => ['required', 'array', 'min:1', 'max:50'],
            'callers.*' => ['required'],
            'mode' => ['required', 'string', Rule::in(['individual', 'bulk', 'round_robin'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
