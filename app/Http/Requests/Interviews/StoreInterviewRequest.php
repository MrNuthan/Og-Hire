<?php

namespace App\Http\Requests\Interviews;

use Illuminate\Foundation\Http\FormRequest;

class StoreInterviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'candidate_id' => ['required', 'string', 'max:32'],
            'designation_round_id' => ['nullable', 'integer'],
            'round_code' => ['nullable', 'string', 'max:60'],
            'round_name' => ['nullable', 'string', 'max:120'],
            'scheduled_at' => ['required', 'date'],
            'mode' => ['required', 'string', 'max:60'],
            'panel' => ['required', 'array', 'min:1'],
            'panel.*' => ['required'],
        ];
    }
}
