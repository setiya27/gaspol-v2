<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;

class StoreLecturerRequest extends FormRequest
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
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:lecturers,user_id'],
            'name' => ['required_without:user_id', 'nullable', 'string', 'max:150'],
            'email' => ['required_without:user_id', 'nullable', 'email', 'max:191', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'nidn' => ['required', 'string', 'max:30', 'unique:lecturers,nidn'],
            'nip' => ['nullable', 'string', 'max:30'],
            'academic_title' => ['nullable', 'string', 'max:80'],
            'expertise' => ['nullable', 'string', 'max:191'],
            'max_supervisees' => ['required', 'integer', 'min:1', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nidn.required' => 'NIDN dosen wajib diisi.',
            'nidn.unique' => 'NIDN sudah terdaftar.',
            'name.required_without' => 'Nama lengkap dosen wajib diisi jika membuat akun baru.',
            'email.required_without' => 'Email dosen wajib diisi jika membuat akun baru.',
            'email.unique' => 'Email sudah terdaftar pada pengguna lain.',
            'max_supervisees.required' => 'Kuota maksimal mahasiswa bimbingan wajib diisi.',
        ];
    }
}
