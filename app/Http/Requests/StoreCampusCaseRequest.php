<?php

namespace App\Http\Requests;

use App\Models\CampusCase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampusCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxUpload = (int) (config('case-evidence.max_upload_kib') ?? 20480);
        $isNamed = $this->input('identity_mode') === 'named';
        $isStudent = $this->input('reporter_type', 'student') === 'student';

        $idRules = ['nullable', 'string', 'max:40'];
        if ($isNamed && $isStudent) {
            $idRules = ['nullable', 'regex:/^\d{7}$/'];
        }

        return [
            'pathway' => ['nullable', Rule::in([CampusCase::PATHWAY_UNION, CampusCase::PATHWAY_INDEPENDENT])],
            'category_id' => ['required', 'exists:categories,id'],
            'subject' => ['required', 'string', 'min:4', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'incident_date' => ['nullable', 'date', 'before_or_equal:today'],
            'location' => ['nullable', 'string', 'max:180'],
            'is_sensitive' => ['nullable', 'boolean'],
            'identity_mode' => ['required', Rule::in(['anonymous', 'named'])],
            'reporter_type' => [$isNamed ? 'required' : 'nullable', Rule::in(['student', 'staff'])],
            'reporter_name' => ['nullable', 'string', 'max:120'],
            'reporter_id_number' => $idRules,
            'reporter_department' => ['nullable', 'string', 'max:120'],
            'reporter_contact' => ['nullable', 'string', 'max:180'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => [
                'file',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime',
                "max:{$maxUpload}",
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'reporter_id_number.regex' => 'Student ID must be exactly 7 digits (numbers only, without letters or characters).',
            'attachments.max' => 'You can upload up to 3 evidence files per report.',
            'attachments.*.mimetypes' => 'Evidence files must be JPG, PNG, WebP, GIF images or MP4, WebM, MOV videos.',
        ];
    }
}
