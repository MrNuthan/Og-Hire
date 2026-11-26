<?php

namespace App\Http\Requests\Candidates;

use Illuminate\Foundation\Http\FormRequest;

class MergeCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'target_candidate_id' => ['required', 'string', 'max:32'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
