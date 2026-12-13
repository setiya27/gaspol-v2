<?php

namespace App\Http\Requests\Student;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Mahasiswa->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $studentId = $this->user()?->student?->id;

        return [
            'nim' => ['required', 'string', 'max:30', Rule::unique('students', 'nim')->ignore($studentId)],
            'program_studi' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'min:2015', 'max:'.(date('Y') + 1)],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'kelas' => ['nullable', 'string', 'max:30'],
            'institution_email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM sudah terdaftar pada akun mahasiswa lain.',
            'angkatan.required' => 'Angkatan wajib diisi.',
            'semester.required' => 'Semester saat ini wajib diisi.',
            'gpa.max' => 'IPK maksimal adalah 4.00.',
        ];
    }
}
