<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReadinessTemplate extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'policy_reference',
        'version',
        'category',
        'description',
        'is_active',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<ReadinessTemplateItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReadinessTemplateItem::class, 'template_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<ReadinessChecklist, $this>
     */
    public function checklists(): HasMany
    {
        return $this->hasMany(ReadinessChecklist::class, 'template_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
