<?php

namespace App\Models;

use App\Enums\ReadinessStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReadinessChecklist extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'participant_id',
        'publication_id',
        'template_id',
        'status',
        'recommendation_notes',
        'evaluated_by',
        'evaluated_at',
        'mbkm_reported_at',
        'mbkm_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReadinessStatus::class,
            'evaluated_at' => 'datetime',
            'mbkm_reported_at' => 'datetime',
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
     * @return BelongsTo<Publication, $this>
     */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /**
     * @return BelongsTo<ReadinessTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ReadinessTemplate::class, 'template_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    /**
     * @return HasMany<ReadinessItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReadinessItem::class)->orderBy('sort_order');
    }
}
