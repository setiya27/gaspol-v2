<?php

namespace App\Http\Requests\Period;

use App\Enums\PeriodStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('periods.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $period = $this->route('period');

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('gaspol_periods', 'code')->ignore($period?->id)],
            'name' => ['required', 'string', 'max:150'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester_type' => ['required', 'string', Rule::in(['ganjil', 'genap'])],
            'registration_open_at' => ['required', 'date'],
            'registration_close_at' => ['required', 'date', 'after:registration_open_at'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'min_semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'min_gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'status' => ['required', 'string', Rule::in(PeriodStatus::values())],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode periode sudah digunakan oleh periode lain.',
            'registration_close_at.after' => 'Tanggal tutup pendaftaran harus setelah tanggal buka.',
            'end_date.after_or_equal' => 'Tanggal selesai periode harus sama atau setelah tanggal mulai.',
        ];
    }
}
