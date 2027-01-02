<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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
            $endsAt = $this->resolveNonShorteningEndsAt(
                userId: $user->id,
                packageId: $package->id,
                proposedEndsAt: $package->access_days !== null
                    ? $startsAt->copy()->addDays($package->access_days)
                    : null,
            );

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

    /**
     * @return Collection<int, Entitlement>
     */
    public function grantFromFreeBundle(User $user, Bundle $bundle): Collection
    {
        return DB::transaction(function () use ($user, $bundle): Collection {
            $packages = $bundle->packages()->get();
            $startsAt = now();
            $proposedEndsAt = $bundle->access_days !== null
                ? $startsAt->copy()->addDays($bundle->access_days)
                : null;

            $granted = collect();
            foreach ($packages as $package) {
                $existing = Entitlement::query()
                    ->where('user_id', $user->id)
                    ->where('package_id', $package->id)
                    ->where('bundle_id', $bundle->id)
                    ->active()
                    ->first();

                if ($existing !== null) {
                    $granted->push($existing);
                    continue;
                }

                $endsAt = $this->resolveNonShorteningEndsAt(
                    userId: $user->id,
                    packageId: $package->id,
                    proposedEndsAt: $proposedEndsAt,
                );

                $granted->push(Entitlement::query()->create([
                    'user_id' => $user->id,
                    'package_id' => $package->id,
                    'source' => Entitlement::SOURCE_FREE,
                    'order_id' => null,
                    'bundle_id' => $bundle->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                ]));
            }

            return $granted;
        });
    }

    public function grantFromFreeAkbar(User $user, TryoutAkbar $akbar): Entitlement
    {
        return DB::transaction(function () use ($user, $akbar): Entitlement {
            $existing = Entitlement::query()
                ->where('user_id', $user->id)
                ->where('tryout_akbar_id', $akbar->id)
                ->active()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            return Entitlement::query()->create([
                'user_id' => $user->id,
                'package_id' => $akbar->package_id,
                'source' => Entitlement::SOURCE_FREE,
                'order_id' => null,
                'tryout_akbar_id' => $akbar->id,
                'starts_at' => now(),
                'ends_at' => null,
            ]);
        });
    }

    /**
     * Membuka seluruh hak akses dari suatu order (paket tunggal, bundling, atau Try Out Akbar) secara idempoten.
     *
     * @return Collection<int, Entitlement>
     */
    public function grantAllFromOrder(Order $order): Collection
    {
        return DB::transaction(function () use ($order): Collection {
            $existing = Entitlement::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->get();

            if ($order->isBundleOrder()) {
                /** @var Bundle $bundle */
                $bundle = $order->bundle()->with('packages')->firstOrFail();
                $startsAt = now();
                $proposedEndsAt = $bundle->access_days !== null
                    ? $startsAt->copy()->addDays($bundle->access_days)
                    : null;

                $existingByPackage = $existing->keyBy('package_id');
                $granted = collect();

                foreach ($bundle->packages as $package) {
                    if ($existingByPackage->has($package->id)) {
                        $granted->push($existingByPackage->get($package->id));
                        continue;
                    }

                    $endsAt = $this->resolveNonShorteningEndsAt(
                        userId: (int) $order->user_id,
                        packageId: (int) $package->id,
                        proposedEndsAt: $proposedEndsAt,
                    );

                    $granted->push(Entitlement::query()->create([
                        'user_id' => $order->user_id,
                        'package_id' => $package->id,
                        'source' => Entitlement::SOURCE_ORDER,
                        'order_id' => $order->id,
                        'bundle_id' => $bundle->id,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                    ]));
                }

                return $granted;
            }

            if ($order->isAkbarOrder()) {
                if ($existing->isNotEmpty()) {
                    return $existing;
                }

                /** @var TryoutAkbar $akbar */
                $akbar = $order->tryoutAkbar()->firstOrFail();

                $entitlement = Entitlement::query()->create([
                    'user_id' => $order->user_id,
                    'package_id' => $akbar->package_id,
                    'source' => Entitlement::SOURCE_ORDER,
                    'order_id' => $order->id,
                    'tryout_akbar_id' => $akbar->id,
                    'starts_at' => now(),
                    'ends_at' => null,
                ]);

                return collect([$entitlement]);
            }

            if ($existing->isNotEmpty()) {
                return $existing;
            }

            /** @var TryoutPackage $package */
            $package = $order->package()->firstOrFail();
            $startsAt = now();
            $proposedEndsAt = $package->access_days !== null
                ? $startsAt->copy()->addDays($package->access_days)
                : null;

            $endsAt = $this->resolveNonShorteningEndsAt(
                userId: (int) $order->user_id,
                packageId: (int) $package->id,
                proposedEndsAt: $proposedEndsAt,
            );

            $entitlement = Entitlement::query()->create([
                'user_id' => $order->user_id,
                'package_id' => $order->package_id,
                'source' => Entitlement::SOURCE_ORDER,
                'order_id' => $order->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            return collect([$entitlement]);
        });
    }

    public function grantFromOrder(Order $order): Entitlement
    {
        return $this->grantAllFromOrder($order)->firstOrFail();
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

    /**
     * Memastikan akses baru tidak pernah memperpendek akses aktif yang sudah dimiliki peserta.
     * Nilai null berarti akses selamanya (paling panjang).
     */
    private function resolveNonShorteningEndsAt(int $userId, int $packageId, ?Carbon $proposedEndsAt): ?Carbon
    {
        if ($proposedEndsAt === null) {
            return null;
        }

        $activeEntitlements = Entitlement::query()
            ->where('user_id', $userId)
            ->where('package_id', $packageId)
            ->active()
            ->get(['ends_at']);

        $effectiveEndsAt = $proposedEndsAt->copy();

        foreach ($activeEntitlements as $existing) {
            if ($existing->ends_at === null) {
                return null;
            }

            if ($existing->ends_at->gt($effectiveEndsAt)) {
                $effectiveEndsAt = $existing->ends_at->copy();
            }
        }

        return $effectiveEndsAt;
    }
}
