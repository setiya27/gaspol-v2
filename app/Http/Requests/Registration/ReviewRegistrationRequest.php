<?php

namespace App\Http\Requests\Registration;

use App\Enums\RegistrationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registration = $this->route('registration');

        return $registration !== null && ($this->user()?->can('review', $registration) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([
                RegistrationStatus::UnderReview->value,
                RegistrationStatus::RevisionNeeded->value,
            ])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
