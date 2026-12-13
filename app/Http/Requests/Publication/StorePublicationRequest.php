<?php

namespace App\Http\Requests\Publication;

use App\Enums\AuthorshipRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('publications.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedMimes = implode(',', config('gaspol.allowed_document_mimes', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('gaspol.max_upload_kb', 10240);

        return [
            'participant_id' => ['required', 'integer', 'exists:participants,id'],
            'title' => ['required', 'string', 'max:191'],
            'output_category' => ['required', 'string', 'max:60'],
            'venue_name' => ['required', 'string', 'max:191'],
            'venue_type' => ['required', 'string', Rule::in(['jurnal_nasional', 'jurnal_internasional', 'konferensi'])],
            'publisher' => ['nullable', 'string', 'max:150'],
            'venue_url' => ['nullable', 'url', 'max:500'],
            'claimed_indexation' => ['nullable', 'string', 'max:80'],
            'authorship_role' => ['required', 'string', Rule::in(AuthorshipRole::values())],
            'co_authors' => ['nullable', 'string', 'max:1000'],
            'similarity_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'target_date' => ['nullable', 'date'],
            'article_url' => ['nullable', 'url', 'max:500'],
            'publication_status_id' => ['required', 'integer', 'exists:publication_statuses,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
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
            'title.required' => 'Judul artikel / karya ilmiah wajib diisi.',
            'venue_name.required' => 'Nama jurnal atau konferensi wajib diisi.',
            'authorship_role.required' => 'Peran mahasiswa dalam kepengarangan wajib dipilih.',
            'similarity_percentage.max' => 'Persentase kemiripan maksimal 100%.',
            'evidence_file.mimes' => 'Format bukti progres harus PDF, DOC, DOCX, JPG, atau PNG.',
        ];
    }
}
