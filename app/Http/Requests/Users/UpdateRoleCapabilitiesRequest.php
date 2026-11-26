<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleCapabilitiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'capabilities' => ['required', 'array'],
            'capabilities.*' => ['required', 'string', 'max:80'],
        ];
    }
}
