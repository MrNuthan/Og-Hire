<?php

namespace App\Http\Requests\Interviews;

use Illuminate\Foundation\Http\FormRequest;

class CheckClashRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'panel' => ['required', 'array', 'min:1'],
            'panel.*' => ['required'],
            'scheduled_at' => ['required', 'date'],
            'exclude_id' => ['nullable', 'string', 'max:20'],
        ];
    }
}
