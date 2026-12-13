<?php

namespace App\Http\Requests\Publication;

use Illuminate\Foundation\Http\FormRequest;

class UpsertResearchProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $participant = $this->route('participant');
        $user = $this->user();

        if (! $participant || ! $user) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_prodi'])) {
            return true;
        }

        return $user->hasRole('mahasiswa') && $participant->student?->user_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'research_topic' => ['required', 'string', 'max:191'],
            'research_field' => ['nullable', 'string', 'max:120'],
            'abstract_summary' => ['nullable', 'string', 'max:3000'],
            'target_output_type' => ['required', 'string', 'max:60'],
            'target_submission_date' => ['nullable', 'date'],
            'target_acceptance_date' => ['nullable', 'date', 'after_or_equal:target_submission_date'],
        ];
    }
}
