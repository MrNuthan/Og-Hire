<?php

namespace App\Http\Requests\Resumes;

use Illuminate\Foundation\Http\FormRequest;

class UploadResumeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) config('oghire.resume_max_size_kb', 10240);

        return [
            'candidate_id' => ['required', 'string', 'max:32'],
            'resume_file' => [
                'required',
                'file',
                'max:' . $maxKb,
                'mimes:pdf,docx',
            ],
        ];
    }
}
