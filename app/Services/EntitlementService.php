<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EntitlementService
{
    public function grantFromFreePackage(User $user, TryoutPackage $package): Entitlement
    {
        return DB::transaction(function () use ($user, $package): Entitlement {
            $existing = Entitlement::query()
                ->where('user_id', $user->id)
                ->where('package_id', $package->id)
                ->active()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $startsAt = now();
            $endsAt = $package->access_days !== null
                ? $startsAt->copy()->addDays($package->access_days)
                : null;

            return Entitlement::query()->create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'source' => Entitlement::SOURCE_FREE,
                'order_id' => null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);
        });
    }

    public function grantFromOrder(Order $order): Entitlement
    {
        return DB::transaction(function () use ($order): Entitlement {
            $existing = Entitlement::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $package = $order->package()->firstOrFail();
            $startsAt = now();
            $endsAt = $package->access_days !== null
                ? $startsAt->copy()->addDays($package->access_days)
                : null;

            return Entitlement::query()->create([
                'user_id' => $order->user_id,
                'package_id' => $order->package_id,
                'source' => Entitlement::SOURCE_ORDER,
                'order_id' => $order->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);
        });
    }

    public function grantByAdmin(
        User $user,
        TryoutPackage $package,
        ?int $accessDays,
        string $adminIdentifier,
        ?string $note = null,
    ): Entitlement {
        return DB::transaction(function () use ($user, $package, $accessDays, $adminIdentifier, $note): Entitlement {
            $startsAt = now();
            $effectiveDays = $accessDays ?? $package->access_days;
            $endsAt = $effectiveDays !== null
                ? $startsAt->copy()->addDays($effectiveDays)
                : null;

            $entitlement = Entitlement::query()->create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'source' => Entitlement::SOURCE_ADMIN,
                'order_id' => null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: $adminIdentifier,
                action: 'entitlement.granted',
                targetType: 'entitlement',
                targetId: $entitlement->id,
                metadata: [
                    'user_id' => $user->id,
                    'package_id' => $package->id,
                    'ends_at' => $endsAt?->toIso8601String(),
                    'note' => $note,
                ],
            );

            return $entitlement;
        });
    }

    public function revokeByAdmin(
        Entitlement $entitlement,
        string $adminIdentifier,
        ?string $note = null,
    ): Entitlement {
        return DB::transaction(function () use ($entitlement, $adminIdentifier, $note): Entitlement {
            if ($entitlement->revoked_at === null) {
                $entitlement->forceFill([
                    'revoked_at' => now(),
                ])->save();

                AuditLog::record(
                    actorType: 'admin',
                    actorIdentifier: $adminIdentifier,
                    action: 'entitlement.revoked',
                    targetType: 'entitlement',
                    targetId: $entitlement->id,
                    metadata: [
                        'user_id' => $entitlement->user_id,
                        'package_id' => $entitlement->package_id,
                        'order_id' => $entitlement->order_id,
                        'note' => $note,
                    ],
                );
            }

            return $entitlement;
        });
    }
}
