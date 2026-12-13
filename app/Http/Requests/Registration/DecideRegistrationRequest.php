<?php

namespace App\Http\Requests\Registration;

use App\Enums\RegistrationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registration = $this->route('registration');

        return $registration !== null && ($this->user()?->can('approve', $registration) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in([
                RegistrationStatus::Accepted->value,
                RegistrationStatus::Rejected->value,
            ])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
