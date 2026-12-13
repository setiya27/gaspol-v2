<?php

namespace App\Models;

use App\Enums\ParticipantStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Participant extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'period_id',
        'registration_id',
        'student_id',
        'status',
        'enrolled_at',
        'completed_at',
        'mbkm_reported_at',
        'mbkm_report_note',
        'last_progress_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ParticipantStatus::class,
            'enrolled_at' => 'datetime',
            'completed_at' => 'datetime',
            'mbkm_reported_at' => 'datetime',
            'last_progress_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<GaspolPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(GaspolPeriod::class, 'period_id');
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return HasMany<DocumentVersion, $this>
     */
    public function documentVersions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    /**
     * @return HasMany<SupervisorAssignment, $this>
     */
    public function supervisorAssignments(): HasMany
    {
        return $this->hasMany(SupervisorAssignment::class)->orderByDesc('is_active')->orderByDesc('assigned_at');
    }

    /**
     * @return HasMany<SupervisorAssignment, $this>
     */
    public function activeSupervisorAssignments(): HasMany
    {
        return $this->hasMany(SupervisorAssignment::class)->where('is_active', true);
    }

    /**
     * @return HasMany<Consultation, $this>
     */
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class)->orderByDesc('scheduled_at');
    }

    /**
     * @return HasMany<SupervisionLog, $this>
     */
    public function supervisionLogs(): HasMany
    {
        return $this->hasMany(SupervisionLog::class)->orderByDesc('consultation_date')->orderByDesc('id');
    }

    /**
     * @return HasOne<ResearchProfile, $this>
     */
    public function researchProfile(): HasOne
    {
        return $this->hasOne(ResearchProfile::class);
    }

    /**
     * @return HasMany<Publication, $this>
     */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class)->orderByDesc('updated_at');
    }

    /**
     * @return HasMany<ReadinessChecklist, $this>
     */
    public function readinessChecklists(): HasMany
    {
        return $this->hasMany(ReadinessChecklist::class)->orderByDesc('updated_at');
    }

    public function isSupervisedBy(User $user): bool
    {
        $lecturerId = $user->lecturer?->id;
        if (! $lecturerId) {
            return false;
        }

        return $this->supervisorAssignments()
            ->where('lecturer_id', $lecturerId)
            ->exists();
    }

    public function isActivelySupervisedBy(User $user): bool
    {
        $lecturerId = $user->lecturer?->id;
        if (! $lecturerId) {
            return false;
        }

        return $this->activeSupervisorAssignments()
            ->where('lecturer_id', $lecturerId)
            ->exists();
    }
}
