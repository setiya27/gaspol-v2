<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('consultations.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'participant_id' => ['required', 'integer', 'exists:participants,id'],
            'lecturer_id' => ['required', 'integer', 'exists:lecturers,id'],
            'scheduled_at' => ['required', 'date'],
            'mode' => ['required', 'string', Rule::in(['offline', 'online'])],
            'location_or_link' => ['required', 'string', 'max:255'],
            'topic' => ['required', 'string', 'max:191'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scheduled_at.required' => 'Waktu jadwal konsultasi wajib diisi.',
            'location_or_link.required' => 'Lokasi ruang atau tautan pertemuan daring wajib diisi.',
            'topic.required' => 'Pokok bahasan konsultasi wajib diisi.',
        ];
    }
}
