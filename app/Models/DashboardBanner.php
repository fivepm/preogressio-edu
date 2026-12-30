<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DashboardBanner extends Model
{
    protected $fillable = [
        'title',
        'image',
        'link_url',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }

    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return route('dashboard-banners.image', [
            'banner' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }

    public function safeLinkUrl(): ?string
    {
        $url = trim((string) ($this->link_url ?? ''));
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }

        return null;
    }

    public function isExternalLink(): bool
    {
        $url = $this->safeLinkUrl();

        return $url !== null && preg_match('#^https?://#i', $url) === 1;
    }
}
