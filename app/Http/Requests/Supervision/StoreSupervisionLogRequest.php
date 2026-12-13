<?php

namespace App\Http\Requests\Supervision;

use App\Enums\FollowUpStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupervisionLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('supervision_logs.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'participant_id' => ['required', 'integer', 'exists:participants,id'],
            'consultation_id' => ['nullable', 'integer', 'exists:consultations,id'],
            'consultation_date' => ['required', 'date'],
            'media_or_location' => ['required', 'string', 'max:191'],
            'topic' => ['required', 'string', 'max:191'],
            'supervisor_notes' => ['required', 'string', 'max:4000'],
            'action_items' => ['required', 'string', 'max:3000'],
            'target_completion_date' => ['nullable', 'date'],
            'follow_up_status' => ['required', 'string', Rule::in(FollowUpStatus::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consultation_date.required' => 'Tanggal bimbingan wajib diisi.',
            'media_or_location.required' => 'Media atau lokasi bimbingan wajib diisi.',
            'topic.required' => 'Pokok bahasan bimbingan wajib diisi.',
            'supervisor_notes.required' => 'Catatan pembimbing wajib diisi.',
            'action_items.required' => 'Tindak lanjut / arahan revisi wajib diisi.',
        ];
    }
}
