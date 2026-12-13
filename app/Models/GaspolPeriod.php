<?php

namespace App\Models;

use App\Enums\PeriodStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GaspolPeriod extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'academic_year',
        'semester_type',
        'registration_open_at',
        'registration_close_at',
        'start_date',
        'end_date',
        'quota',
        'min_semester',
        'min_gpa',
        'status',
        'is_archived',
        'archived_at',
        'description',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PeriodStatus::class,
            'registration_open_at' => 'datetime',
            'registration_close_at' => 'datetime',
            'start_date' => 'date',
            'end_date' => 'date',
            'quota' => 'integer',
            'min_semester' => 'integer',
            'min_gpa' => 'decimal:2',
            'is_archived' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'period_id');
    }

    /**
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class, 'period_id');
    }

    /**
     * @return HasMany<Announcement, $this>
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'period_id');
    }

    public function isAcceptingRegistrations(): bool
    {
        if ($this->is_archived || $this->status !== PeriodStatus::Open) {
            return false;
        }

        $now = now();

        return $now->greaterThanOrEqualTo($this->registration_open_at)
            && $now->lessThanOrEqualTo($this->registration_close_at);
    }
}
