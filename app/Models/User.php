<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'profile_photo',
    'google_id',
    'phone',
    'gender',
    'birth_date',
    'password',
    'email_verified_at',
    'active_session_token',
])]
#[Hidden(['password', 'remember_token', 'active_session_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<EmailOtp, $this>
     */
    public function emailOtps(): HasMany
    {
        return $this->hasMany(EmailOtp::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Entitlement, $this>
     */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class);
    }

    /**
     * @return HasMany<Attempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    /**
     * @return HasMany<ClassEnrollment, $this>
     */
    public function classEnrollments(): HasMany
    {
        return $this->hasMany(ClassEnrollment::class);
    }

    /**
     * @return HasMany<VideoProgress, $this>
     */
    public function videoProgress(): HasMany
    {
        return $this->hasMany(VideoProgress::class);
    }

    public function hasActiveEntitlement(TryoutPackage|int $package): bool
    {
        $packageId = $package instanceof TryoutPackage ? $package->id : $package;

        return $this->entitlements()
            ->where('package_id', $packageId)
            ->active()
            ->exists();
    }

    public function hasActiveBundleEntitlement(Bundle|int $bundle): bool
    {
        $bundleId = $bundle instanceof Bundle ? $bundle->id : $bundle;

        return $this->entitlements()
            ->where('bundle_id', $bundleId)
            ->active()
            ->exists();
    }

    public function hasActiveAkbarEntitlement(TryoutAkbar|int $akbar): bool
    {
        $akbarId = $akbar instanceof TryoutAkbar ? $akbar->id : $akbar;

        return $this->entitlements()
            ->where('tryout_akbar_id', $akbarId)
            ->active()
            ->exists();
    }

    public function hasActiveClassEnrollment(OfflineClass|int $offlineClass): bool
    {
        $classId = $offlineClass instanceof OfflineClass ? $offlineClass->id : $offlineClass;

        return $this->classEnrollments()
            ->where('offline_class_id', $classId)
            ->active()
            ->exists();
    }

    public function hasCompletedProfile(): bool
    {
        return is_string($this->phone)
            && $this->phone !== ''
            && is_string($this->gender)
            && $this->gender !== ''
            && $this->birth_date !== null;
    }

    public function profilePhotoUrl(): ?string
    {
        if (! filled($this->profile_photo)) {
            return null;
        }

        return route('profile.photo.show', [
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }

    public function hasPassword(): bool
    {
        return is_string($this->password) && $this->password !== '';
    }

    public function genderLabel(): string
    {
        return match ($this->gender) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }
}
