<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ReadinessItem extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'readiness_checklist_id',
        'template_item_id',
        'item_code_snapshot',
        'item_label_snapshot',
        'item_description_snapshot',
        'is_required_snapshot',
        'sort_order',
        'is_fulfilled',
        'student_evidence_note',
        'document_version_id',
        'reviewer_note',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required_snapshot' => 'boolean',
            'sort_order' => 'integer',
            'is_fulfilled' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ReadinessChecklist, $this>
     */
    public function checklist(): BelongsTo
    {
        return $this->belongsTo(ReadinessChecklist::class, 'readiness_checklist_id');
    }

    /**
     * @return BelongsTo<ReadinessTemplateItem, $this>
     */
    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(ReadinessTemplateItem::class, 'template_item_id');
    }

    /**
     * @return BelongsTo<DocumentVersion, $this>
     */
    public function documentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return MorphMany<DocumentVersion, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(DocumentVersion::class, 'documentable')->orderByDesc('version_number');
    }
}
