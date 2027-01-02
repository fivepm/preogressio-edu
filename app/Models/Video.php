<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'subtest',
    'sub_material_id',
    'title',
    'description',
    'bunny_video_id',
    'duration_seconds',
    'sort_order',
    'encoding_status',
    'encode_progress',
    'bunny_status_code',
    'status',
])]
class Video extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const ENCODING_UPLOADING = 'uploading';

    public const ENCODING_PROCESSING = 'processing';

    public const ENCODING_READY = 'ready';

    public const ENCODING_FAILED = 'failed';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'sort_order' => 'integer',
            'encode_progress' => 'integer',
            'bunny_status_code' => 'integer',
        ];
    }

    /**
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopePublishedReady(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->where('encoding_status', self::ENCODING_READY);
    }

    /**
     * @return BelongsTo<SubMaterial, $this>
     */
    public function subMaterial(): BelongsTo
    {
        return $this->belongsTo(SubMaterial::class, 'sub_material_id');
    }

    /**
     * @return BelongsToMany<TryoutPackage, $this>
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(TryoutPackage::class, 'video_package', 'video_id', 'package_id')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Bundle, $this>
     */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class, 'video_bundle', 'video_id', 'bundle_id')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<OfflineClass, $this>
     */
    public function offlineClasses(): BelongsToMany
    {
        return $this->belongsToMany(OfflineClass::class, 'video_offline_class', 'video_id', 'offline_class_id')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    /**
     * @return HasMany<VideoProgress, $this>
     */
    public function progressRecords(): HasMany
    {
        return $this->hasMany(VideoProgress::class, 'video_id');
    }

    public function isReady(): bool
    {
        return $this->encoding_status === self::ENCODING_READY;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function canBePublished(): bool
    {
        return $this->isReady();
    }

    public function subtestLabel(): string
    {
        return SubMaterial::labelForSubtest((string) $this->subtest);
    }

    public function encodingStatusLabel(): string
    {
        return match ($this->encoding_status) {
            self::ENCODING_READY => 'Siap',
            self::ENCODING_PROCESSING => 'Memproses',
            self::ENCODING_FAILED => 'Gagal',
            default => 'Mengunggah',
        };
    }

    public function statusLabel(): string
    {
        return $this->isPublished() ? 'Terbit' : 'Draft';
    }

    public function formattedDuration(): string
    {
        $seconds = max(0, (int) $this->duration_seconds);
        if ($seconds === 0) {
            return '00:00';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rem = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $rem);
        }

        return sprintf('%02d:%02d', $minutes, $rem);
    }
}
