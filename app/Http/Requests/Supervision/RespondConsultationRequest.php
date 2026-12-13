<?php

namespace App\Http\Requests\Supervision;

use App\Enums\ConsultationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $consultation = $this->route('consultation');

        return $consultation !== null && ($this->user()?->can('respond', $consultation) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([
                ConsultationStatus::Approved->value,
                ConsultationStatus::Rescheduled->value,
                ConsultationStatus::Completed->value,
                ConsultationStatus::Cancelled->value,
            ])],
            'scheduled_at' => ['required_if:status,rescheduled', 'nullable', 'date'],
            'reschedule_reason' => ['required_if:status,rescheduled', 'nullable', 'string', 'max:1000'],
            'lecturer_notes' => ['nullable', 'string', 'max:1500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scheduled_at.required_if' => 'Jadwal pengganti wajib diisi jika menjadwalkan ulang.',
            'reschedule_reason.required_if' => 'Alasan penjadwalan ulang wajib diisi.',
        ];
    }
}
