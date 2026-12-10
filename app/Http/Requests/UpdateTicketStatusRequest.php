<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTicketStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('updateStatus', $this->route('ticket')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxUpload = config('ticket-evidence.max_upload_kib') ?? 5120;

        return [
            'status' => 'required|in:assigned,in_progress,resolved',
            'resolution_evidence' => "required_if:status,resolved|image|max:{$maxUpload}",
        ];
    }
}
