<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLecturerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('lecturers.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $lecturer = $this->route('lecturer');

        return [
            'name' => ['required', 'string', 'max:150'],
            'nidn' => ['required', 'string', 'max:30', Rule::unique('lecturers', 'nidn')->ignore($lecturer?->id)],
            'nip' => ['nullable', 'string', 'max:30'],
            'academic_title' => ['nullable', 'string', 'max:80'],
            'expertise' => ['nullable', 'string', 'max:191'],
            'max_supervisees' => ['required', 'integer', 'min:1', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
