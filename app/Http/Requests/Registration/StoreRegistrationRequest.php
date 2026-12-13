<?php

namespace App\Http\Requests\Registration;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('registrations.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedMimes = implode(',', config('gaspol.allowed_document_mimes', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('gaspol.max_upload_kb', 10240);

        return [
            'period_id' => ['required', 'integer', 'exists:gaspol_periods,id'],
            'research_topic' => ['required', 'string', 'max:191'],
            'publication_plan' => ['required', 'string', 'max:3000'],
            'target_venue' => ['nullable', 'string', 'max:191'],
            'document' => ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period_id.required' => 'Periode GASPOL wajib dipilih.',
            'research_topic.required' => 'Topik atau minat penelitian wajib diisi.',
            'publication_plan.required' => 'Rencana karya/publikasi wajib diisi.',
            'document.mimes' => 'Format dokumen awal harus berupa PDF, DOC, DOCX, JPG, atau PNG.',
            'document.max' => 'Ukuran berkas maksimal 10 MB.',
        ];
    }
}
