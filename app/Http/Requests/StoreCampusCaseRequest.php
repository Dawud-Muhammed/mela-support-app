<?php

namespace App\Http\Requests;

use App\Models\CampusCase;
use App\Models\Category;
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
            $idRules = ['nullable', 'regex:/\A[0-9]{7}\z/'];
        }

        return [
            'pathway' => ['nullable', Rule::in([CampusCase::PATHWAY_UNION, CampusCase::PATHWAY_INDEPENDENT])],
            'category_id' => [
                'bail',
                'required',
                is_string($this->input('category_id')) ? 'integer' : 'integer:strict',
                Rule::exists(Category::class, 'id')->where('is_active', true),
            ],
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
                'bail',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime',
                "max:{$maxUpload}",
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Choose an available report category.',
            'reporter_id_number.regex' => 'Student ID must be exactly 7 digits (numbers only, without letters or characters).',
            'attachments.max' => 'You can upload up to 3 evidence files per report.',
            'attachments.*.mimetypes' => 'Evidence files must be JPG, PNG, WebP, GIF images or MP4, WebM, MOV videos.',
        ];
    }
}
