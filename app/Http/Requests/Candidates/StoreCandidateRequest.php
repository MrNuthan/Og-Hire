<?php

namespace App\Http\Requests\Candidates;

use App\Services\CandidateService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:32'],
            'mobile_raw' => ['nullable', 'string', 'max:32'],
            'country_code' => ['nullable', 'string', 'max:8'],
            'd' => ['required_without:designation_id', 'nullable', 'string', 'max:100'],
            'designation_id' => ['required_without:d', 'nullable', 'integer'],
            'stage' => ['sometimes', 'string', Rule::in(array_keys(CandidateService::STAGES))],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'screening_summary' => ['nullable', 'string', 'max:5000'],
            'current_ctc' => ['nullable', 'numeric', 'min:0'],
            'expected_ctc' => ['nullable', 'numeric', 'min:0'],
            'notice_period_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
        ];
    }
}
