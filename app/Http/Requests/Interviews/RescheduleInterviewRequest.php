<?php

namespace App\Http\Requests\Interviews;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleInterviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'scheduled_at' => ['required', 'date'],
            'mode' => ['sometimes', 'string', 'max:60'],
            'reason' => ['nullable', 'string', 'max:255'],
            'panel' => ['sometimes', 'array', 'min:1'],
        ];
    }
}
