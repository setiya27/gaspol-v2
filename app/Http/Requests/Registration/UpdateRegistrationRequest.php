<?php

namespace App\Http\Requests\Registration;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registration = $this->route('registration');

        return $registration !== null && ($this->user()?->can('update', $registration) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedMimes = implode(',', config('gaspol.allowed_document_mimes', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('gaspol.max_upload_kb', 10240);

        return [
            'research_topic' => ['required', 'string', 'max:191'],
            'publication_plan' => ['required', 'string', 'max:3000'],
            'target_venue' => ['nullable', 'string', 'max:191'],
            'document' => ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ];
    }
}
