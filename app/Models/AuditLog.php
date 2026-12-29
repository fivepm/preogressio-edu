<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'actor_type',
    'actor_identifier',
    'action',
    'target_type',
    'target_id',
    'metadata',
    'created_at',
])]
class AuditLog extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $actorType,
        ?string $actorIdentifier,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        array $metadata = [],
    ): self {
        return self::query()->create([
            'actor_type' => $actorType,
            'actor_identifier' => $actorIdentifier,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
