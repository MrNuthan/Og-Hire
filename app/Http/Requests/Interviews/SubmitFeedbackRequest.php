<?php

namespace App\Http\Requests\Interviews;

use Illuminate\Foundation\Http\FormRequest;

class SubmitFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'verdict' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'scores' => ['sometimes', 'array'],
            'scores.*.designation_criterion_id' => ['nullable', 'integer'],
            'scores.*.criterion' => ['nullable', 'string', 'max:160'],
            'scores.*.score' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }
}
