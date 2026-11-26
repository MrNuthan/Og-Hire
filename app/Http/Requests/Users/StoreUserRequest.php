<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:80', 'unique:users,username'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required_without:role_id', 'string', 'max:80'],
            'role_id' => ['required_without:role', 'integer'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ];
    }
}
