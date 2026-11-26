<?php

namespace App\Http\Requests\Candidates;

use App\Services\CandidateService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'mobile_raw' => ['sometimes', 'nullable', 'string', 'max:32'],
            'country_code' => ['nullable', 'string', 'max:8'],
            'd' => ['sometimes', 'string', 'max:100'],
            'designation_id' => ['sometimes', 'integer'],
            'stage' => ['sometimes', 'string', Rule::in(array_keys(CandidateService::STAGES))],
            'stage_cause' => ['sometimes', 'nullable', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'screening_summary' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'current_ctc' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'expected_ctc' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'notice_period_days' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3650'],
        ];
    }
}
