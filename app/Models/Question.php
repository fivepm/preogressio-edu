<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'sub_material_id',
    'body',
    'image',
    'explanation',
    'key_master',
    'explanation_image',
    'status',
    'created_by',
    'updated_by',
])]
class Question extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_READY = 'ready';

    public const STATUS_ARCHIVED = 'archived';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_READY,
        self::STATUS_ARCHIVED,
    ];

    /**
     * @return BelongsTo<SubMaterial, $this>
     */
    public function subMaterial(): BelongsTo
    {
        return $this->belongsTo(SubMaterial::class, 'sub_material_id');
    }

    /**
     * @return HasMany<QuestionOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class, 'question_id')->orderBy('label');
    }

    /**
     * @return BelongsToMany<TryoutPackage, $this>
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(TryoutPackage::class, 'package_question', 'question_id', 'package_id')
            ->withPivot('position')
            ->withTimestamps();
    }

    /**
     * @return BelongsTo<Operator, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Operator::class, 'created_by');
    }

    /**
     * @return BelongsTo<Operator, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(Operator::class, 'updated_by');
    }

    public function subtest(): ?string
    {
        return $this->subMaterial?->subtest;
    }

    public function isInAnyPackage(): bool
    {
        return $this->packages()->exists();
    }

    public function isInPublishedPackage(): bool
    {
        return $this->packages()
            ->where('tryout_packages.status', TryoutPackage::STATUS_PUBLISHED)
            ->exists();
    }

    public function canBeDeleted(): bool
    {
        return ! $this->isInAnyPackage();
    }

    public function canBeEdited(): bool
    {
        return ! $this->isInPublishedPackage();
    }

    public function canBeArchived(): bool
    {
        return ! $this->isInPublishedPackage();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_READY => 'Siap Dipakai',
            self::STATUS_ARCHIVED => 'Diarsipkan',
            default => 'Draft',
        };
    }
}
