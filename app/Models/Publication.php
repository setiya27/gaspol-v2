<?php

namespace App\Models;

use App\Enums\AuthorshipRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Publication extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'participant_id',
        'research_profile_id',
        'title',
        'output_category',
        'venue_name',
        'venue_type',
        'publisher',
        'venue_url',
        'claimed_indexation',
        'authorship_role',
        'co_authors',
        'similarity_percentage',
        'target_date',
        'submitted_at',
        'accepted_at',
        'published_at',
        'article_url',
        'publication_status_id',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'authorship_role' => AuthorshipRole::class,
            'similarity_percentage' => 'decimal:2',
            'target_date' => 'date',
            'submitted_at' => 'date',
            'accepted_at' => 'date',
            'published_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * @return BelongsTo<ResearchProfile, $this>
     */
    public function researchProfile(): BelongsTo
    {
        return $this->belongsTo(ResearchProfile::class);
    }

    /**
     * @return BelongsTo<PublicationStatus, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(PublicationStatus::class, 'publication_status_id');
    }

    /**
     * @return HasMany<PublicationStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(PublicationStatusHistory::class)->orderByDesc('changed_at')->orderByDesc('id');
    }

    /**
     * @return MorphMany<DocumentVersion, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(DocumentVersion::class, 'documentable')->orderByDesc('version_number');
    }
}
