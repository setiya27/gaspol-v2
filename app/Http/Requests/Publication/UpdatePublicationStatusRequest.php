<?php

namespace App\Http\Requests\Publication;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePublicationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $publication = $this->route('publication');

        return $publication !== null && ($this->user()?->can('updateStatus', $publication) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedMimes = implode(',', config('gaspol.allowed_document_mimes', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('gaspol.max_upload_kb', 10240);

        return [
            'publication_status_id' => ['required', 'integer', 'exists:publication_statuses,id'],
            'notes' => ['required', 'string', 'max:2000'],
            'actual_date' => ['nullable', 'date'],
            'evidence_file' => ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
            'external_url' => ['nullable', 'url', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'publication_status_id.required' => 'Status publikasi tujuan wajib dipilih.',
            'notes.required' => 'Catatan perkembangan / alasan perubahan status wajib diisi.',
            'evidence_file.mimes' => 'Format bukti progres harus PDF, DOC, DOCX, JPG, atau PNG.',
        ];
    }
}
