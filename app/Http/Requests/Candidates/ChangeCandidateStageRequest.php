<?php

namespace App\Http\Requests\Candidates;

use App\Services\CandidateService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeCandidateStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stage' => ['required', 'string', Rule::in(array_keys(CandidateService::STAGES))],
            'cause' => ['required', 'string', 'max:120'],
        ];
    }
}
