<?php

namespace App\Http\Requests;

use App\Models\CampusCase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCampusCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('case')) ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(CampusCase::STATUSES))],
            'assigned_to' => ['bail', 'nullable', 'integer', 'exists:users,id'],
            'referred_office' => ['nullable', 'string', 'max:160'],
            'referred_contact' => ['nullable', 'string', 'max:160'],
            'next_follow_up_at' => ['nullable', 'date'],
            'resolution_summary' => ['nullable', 'required_if:status,'.CampusCase::STATUS_RESOLVED, 'string', 'max:3000'],
            'public_note' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'resolution_summary.required_if' => 'Please summarize the confirmed outcome before marking this case resolved.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('union.cases.show', ['case' => $this->route('case')->reference]);
    }
}
