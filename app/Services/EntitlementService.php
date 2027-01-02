<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\ClassEnrollment;
use App\Models\Entitlement;
use App\Models\OfflineClass;
use App\Models\Order;
use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

            if ($order->isClassOrder()) {
                return $this->grantOfflineClassAccessFromOrderLocked($order, $existing);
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

    public function grantFromOrder(Order $order): ?Entitlement
    {
        return $this->grantAllFromOrder($order)->first();
    }

    /**
     * Menambahkan peserta ke kelas offline secara manual oleh admin (dengan lock kuota),
     * lalu membuka akses paket try out terkait sampai tanggal selesai kelas (atau custom).
     */
    public function enrollUserToOfflineClassByAdmin(
        User $user,
        OfflineClass $offlineClass,
        string $adminIdentifier,
        ?Carbon $customEndsAt = null,
        ?string $note = null,
    ): ClassEnrollment {
        return Cache::lock("offline_class_quota_{$offlineClass->id}", 10)->block(5, function () use (
            $user,
            $offlineClass,
            $adminIdentifier,
            $customEndsAt,
            $note,
        ): ClassEnrollment {
            return DB::transaction(function () use ($user, $offlineClass, $adminIdentifier, $customEndsAt, $note): ClassEnrollment {
                /** @var OfflineClass $lockedClass */
                $lockedClass = OfflineClass::query()
                    ->whereKey($offlineClass->id)
                    ->with('packages')
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingEnrollment = ClassEnrollment::query()
                    ->where('offline_class_id', $lockedClass->id)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingEnrollment !== null && $existingEnrollment->revoked_at === null) {
                    throw ValidationException::withMessages([
                        'email' => 'Peserta ini sudah terdaftar di kelas tersebut.',
                    ]);
                }

                if ($lockedClass->occupiedSeatsCount() >= $lockedClass->quota) {
                    throw ValidationException::withMessages([
                        'email' => 'Kuota kelas sudah penuh (termasuk kursi yang sedang ditahan order menunggu pembayaran).',
                    ]);
                }

                $startsAt = now();
                $endsAt = $customEndsAt ?? $lockedClass->ends_at->copy();

                if ($existingEnrollment !== null) {
                    $existingEnrollment->update([
                        'source' => ClassEnrollment::SOURCE_ADMIN,
                        'order_id' => null,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'revoked_at' => null,
                        'note' => $note,
                    ]);
                    $enrollment = $existingEnrollment->fresh();
                } else {
                    $enrollment = ClassEnrollment::query()->create([
                        'offline_class_id' => $lockedClass->id,
                        'user_id' => $user->id,
                        'source' => ClassEnrollment::SOURCE_ADMIN,
                        'order_id' => null,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'note' => $note,
                    ]);
                }

                foreach ($lockedClass->packages as $package) {
                    $effectiveEndsAt = $this->resolveNonShorteningEndsAt(
                        userId: $user->id,
                        packageId: (int) $package->id,
                        proposedEndsAt: $endsAt,
                    );

                    Entitlement::query()->create([
                        'user_id' => $user->id,
                        'package_id' => $package->id,
                        'source' => Entitlement::SOURCE_ADMIN,
                        'order_id' => null,
                        'offline_class_id' => $lockedClass->id,
                        'starts_at' => $startsAt,
                        'ends_at' => $effectiveEndsAt,
                    ]);
                }

                AuditLog::record(
                    actorType: 'admin',
                    actorIdentifier: $adminIdentifier,
                    action: 'offline_class.participant_added',
                    targetType: 'class_enrollment',
                    targetId: $enrollment->id,
                    metadata: [
                        'offline_class_id' => $lockedClass->id,
                        'user_id' => $user->id,
                        'ends_at' => $endsAt->toIso8601String(),
                        'note' => $note,
                    ],
                );

                return $enrollment;
            });
        });
    }

    /**
     * Memperpanjang masa akses kelas offline (dan entitlement paket yang berasal dari kelas tersebut)
     * tanpa pernah mempersingkat akses paket lain yang lebih panjang.
     */
    public function extendClassEnrollment(
        ClassEnrollment $enrollment,
        Carbon $newEndsAt,
        string $adminIdentifier,
        ?string $note = null,
    ): ClassEnrollment {
        return DB::transaction(function () use ($enrollment, $newEndsAt, $adminIdentifier, $note): ClassEnrollment {
            /** @var ClassEnrollment $locked */
            $locked = ClassEnrollment::query()
                ->whereKey($enrollment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($newEndsAt->lte($locked->ends_at)) {
                throw ValidationException::withMessages([
                    'ends_at' => 'Tanggal perpanjangan harus lebih baru dari tanggal berakhir saat ini.',
                ]);
            }

            $oldEndsAt = $locked->ends_at->copy();

            $locked->update([
                'ends_at' => $newEndsAt,
                'revoked_at' => null,
                'note' => $note ?: $locked->note,
            ]);

            // Perpanjang entitlement paket yang berasal dari kelas ini tanpa mempersingkat yang lebih panjang/selamanya.
            $classEntitlements = Entitlement::query()
                ->where('user_id', $locked->user_id)
                ->where('offline_class_id', $locked->offline_class_id)
                ->whereNull('revoked_at')
                ->get();

            foreach ($classEntitlements as $entitlement) {
                if ($entitlement->ends_at !== null && $entitlement->ends_at->lt($newEndsAt)) {
                    $entitlement->update(['ends_at' => $newEndsAt]);
                }
            }

            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: $adminIdentifier,
                action: 'offline_class.access_extended',
                targetType: 'class_enrollment',
                targetId: $locked->id,
                metadata: [
                    'offline_class_id' => $locked->offline_class_id,
                    'user_id' => $locked->user_id,
                    'old_ends_at' => $oldEndsAt->toIso8601String(),
                    'new_ends_at' => $newEndsAt->toIso8601String(),
                    'note' => $note,
                ],
            );

            return $locked->fresh() ?? $locked;
        });
    }

    /**
     * @param  Collection<int, Entitlement>  $existing
     * @return Collection<int, Entitlement>
     */
    private function grantOfflineClassAccessFromOrderLocked(Order $order, Collection $existing): Collection
    {
        /** @var OfflineClass $offlineClass */
        $offlineClass = $order->offlineClass()->with('packages')->firstOrFail();
        $startsAt = now();
        $proposedEndsAt = $offlineClass->ends_at->copy();

        $enrollment = ClassEnrollment::query()
            ->where('offline_class_id', $offlineClass->id)
            ->where('user_id', $order->user_id)
            ->lockForUpdate()
            ->first();

        if ($enrollment === null) {
            ClassEnrollment::query()->create([
                'offline_class_id' => $offlineClass->id,
                'user_id' => $order->user_id,
                'source' => $order->grand_total === 0 ? ClassEnrollment::SOURCE_FREE : ClassEnrollment::SOURCE_ORDER,
                'order_id' => $order->id,
                'starts_at' => $startsAt,
                'ends_at' => $proposedEndsAt,
            ]);
        } elseif ($enrollment->revoked_at !== null || $enrollment->ends_at->lt($proposedEndsAt)) {
            $enrollment->update([
                'order_id' => $enrollment->order_id ?? $order->id,
                'ends_at' => $enrollment->ends_at->gt($proposedEndsAt) ? $enrollment->ends_at : $proposedEndsAt,
                'revoked_at' => null,
            ]);
        }

        $existingByPackage = $existing->keyBy('package_id');
        $granted = collect();

        foreach ($offlineClass->packages as $package) {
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
                'offline_class_id' => $offlineClass->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]));
        }

        return $granted;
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
