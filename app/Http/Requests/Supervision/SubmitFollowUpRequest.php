<?php

namespace App\Http\Requests\Supervision;

use App\Enums\FollowUpStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        $log = $this->route('supervisionLog');

        return $log !== null && ($this->user()?->can('respond', $log) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedMimes = implode(',', config('gaspol.allowed_document_mimes', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('gaspol.max_upload_kb', 10240);

        return [
            'student_follow_up_note' => ['required', 'string', 'max:3000'],
            'follow_up_status' => ['required', 'string', Rule::in([
                FollowUpStatus::InProgress->value,
                FollowUpStatus::Completed->value,
            ])],
            'document_title' => ['nullable', 'string', 'max:191'],
            'manuscript' => ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
            'external_url' => ['nullable', 'url', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_follow_up_note.required' => 'Catatan tindak lanjut wajib diisi.',
            'manuscript.mimes' => 'Format berkas naskah harus PDF, DOC, DOCX, JPG, atau PNG.',
            'manuscript.max' => 'Ukuran berkas maksimal 10 MB.',
            'external_url.url' => 'Format tautan eksternal tidak valid (harus diawali http:// atau https://).',
        ];
    }
}
