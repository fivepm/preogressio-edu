<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\ClassEnrollment;
use App\Models\Entitlement;
use App\Models\OfflineClass;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoProgress;
use Illuminate\Support\Collection;

class VideoAccessService
{
    public function canWatch(User $user, Video $video): bool
    {
        if (! $video->isPublished() || ! $video->isReady()) {
            return false;
        }

        // Cek akses lewat paket try out
        $activePackageIds = Entitlement::query()
            ->where('user_id', $user->id)
            ->active()
            ->pluck('package_id')
            ->filter()
            ->unique()
            ->all();

        if ($activePackageIds !== [] && $video->packages()->whereIn('tryout_packages.id', $activePackageIds)->exists()) {
            return true;
        }

        // Cek akses lewat bundling
        $activeBundleIds = Entitlement::query()
            ->where('user_id', $user->id)
            ->whereNotNull('bundle_id')
            ->active()
            ->pluck('bundle_id')
            ->filter()
            ->unique()
            ->all();

        if ($activeBundleIds !== [] && $video->bundles()->whereIn('bundles.id', $activeBundleIds)->exists()) {
            return true;
        }

        // Cek akses lewat kelas offline
        $activeClassIds = ClassEnrollment::query()
            ->where('user_id', $user->id)
            ->active()
            ->pluck('offline_class_id')
            ->filter()
            ->unique()
            ->all();

        if ($activeClassIds !== [] && $video->offlineClasses()->whereIn('offline_classes.id', $activeClassIds)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * @return Collection<int, Video>
     */
    public function accessibleVideosForPackage(User $user, TryoutPackage $package): Collection
    {
        if (! $user->hasActiveEntitlement($package)) {
            return collect();
        }

        return $package->videos()
            ->publishedReady()
            ->with(['subMaterial'])
            ->get();
    }

    /**
     * @return Collection<int, Video>
     */
    public function accessibleVideosForBundle(User $user, Bundle $bundle): Collection
    {
        if (! $user->hasActiveBundleEntitlement($bundle)) {
            return collect();
        }

        return $bundle->videos()
            ->publishedReady()
            ->with(['subMaterial'])
            ->get();
    }

    /**
     * @return Collection<int, Video>
     */
    public function accessibleVideosForOfflineClass(User $user, OfflineClass $offlineClass): Collection
    {
        if (! $user->hasActiveClassEnrollment($offlineClass)) {
            return collect();
        }

        return $offlineClass->videos()
            ->publishedReady()
            ->with(['subMaterial'])
            ->get();
    }

    /**
     * Mengambil progres tontonan peserta untuk sekumpulan video, diindeks berdasarkan video_id.
     *
     * @param  Collection<int, Video>  $videos
     * @return Collection<int, VideoProgress>
     */
    public function progressMapForUser(User $user, Collection $videos): Collection
    {
        $videoIds = $videos->pluck('id')->all();
        if ($videoIds === []) {
            return collect();
        }

        return VideoProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('video_id', $videoIds)
            ->get()
            ->keyBy('video_id');
    }

    public function recordProgress(
        User $user,
        Video $video,
        int $currentSeconds,
        int $durationSeconds = 0,
        bool $ended = false,
    ): VideoProgress {
        $safeCurrent = max(0, $currentSeconds);
        $effectiveDuration = $durationSeconds > 0
            ? $durationSeconds
            : max(0, (int) $video->duration_seconds);

        if ($effectiveDuration > 0 && $safeCurrent > $effectiveDuration) {
            $safeCurrent = $effectiveDuration;
        }

        $progress = VideoProgress::query()->firstOrNew([
            'user_id' => $user->id,
            'video_id' => $video->id,
        ]);

        $newMax = max((int) ($progress->max_position_seconds ?? 0), $safeCurrent);
        if ($ended && $effectiveDuration > 0) {
            $newMax = $effectiveDuration;
            $safeCurrent = $effectiveDuration;
        }

        $isCompleted = $progress->completed_at !== null
            || $ended
            || ($effectiveDuration > 0 && ($newMax / $effectiveDuration) >= 0.9);

        $progress->fill([
            'last_position_seconds' => $safeCurrent,
            'max_position_seconds' => $newMax,
            'duration_seconds' => $effectiveDuration > 0 ? $effectiveDuration : (int) ($progress->duration_seconds ?? 0),
            'completed_at' => $isCompleted ? ($progress->completed_at ?? now()) : null,
            'last_watched_at' => now(),
        ]);

        $progress->save();

        return $progress;
    }
}
