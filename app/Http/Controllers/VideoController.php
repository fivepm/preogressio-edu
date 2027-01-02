<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\OfflineClass;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\Video;
use App\Services\Bunny\BunnyStreamClient;
use App\Services\Bunny\BunnyStreamException;
use App\Services\VideoAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function __construct(
        private readonly VideoAccessService $videoAccess,
        private readonly BunnyStreamClient $bunnyClient,
    ) {}

    public function show(Request $request, Video $video): View
    {
        /** @var User $user */
        $user = $request->user();

        if (! $this->videoAccess->canWatch($user, $video)) {
            abort(403, 'Anda tidak memiliki akses aktif untuk menonton video ini.');
        }

        $video->load('subMaterial');

        $embedUrl = null;
        $embedExpiresAt = null;
        $embedError = null;

        try {
            $embed = $this->bunnyClient->generateEmbedUrl($video->bunny_video_id);
            $embedUrl = $embed['url'];
            $embedExpiresAt = $embed['expires'];
        } catch (BunnyStreamException $exception) {
            $embedError = $exception->getMessage();
        }

        [$playlist, $contextLabel, $backUrl, $contextQuery] = $this->resolvePlaylistContext($request, $user, $video);
        $progressMap = $this->videoAccess->progressMapForUser($user, $playlist);
        $currentProgress = $progressMap->get($video->id);

        return view('videos.show', [
            'video' => $video,
            'embedUrl' => $embedUrl,
            'embedExpiresAt' => $embedExpiresAt,
            'embedError' => $embedError,
            'playlist' => $playlist,
            'progressMap' => $progressMap,
            'currentProgress' => $currentProgress,
            'contextLabel' => $contextLabel,
            'backUrl' => $backUrl,
            'contextQuery' => $contextQuery,
        ]);
    }

    public function saveProgress(Request $request, Video $video): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $this->videoAccess->canWatch($user, $video)) {
            return response()->json(['message' => 'Akses video ditolak.'], 403);
        }

        $validated = $request->validate([
            'current_seconds' => ['required', 'numeric', 'min:0', 'max:86400'],
            'duration_seconds' => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'ended' => ['nullable', 'boolean'],
        ]);

        $progress = $this->videoAccess->recordProgress(
            user: $user,
            video: $video,
            currentSeconds: (int) floor((float) $validated['current_seconds']),
            durationSeconds: (int) round((float) ($validated['duration_seconds'] ?? 0)),
            ended: (bool) ($validated['ended'] ?? false),
        );

        return response()->json([
            'status' => 'ok',
            'progress' => [
                'last_position_seconds' => $progress->last_position_seconds,
                'max_position_seconds' => $progress->max_position_seconds,
                'duration_seconds' => $progress->duration_seconds,
                'percent' => $progress->progressPercent(),
                'completed' => $progress->isCompleted(),
            ],
        ]);
    }

    /**
     * @return array{0: Collection<int, Video>, 1: string, 2: string, 3: array<string, string>}
     */
    private function resolvePlaylistContext(Request $request, User $user, Video $video): array
    {
        $source = trim((string) $request->query('sumber', ''));
        $slug = trim((string) $request->query('ref', ''));

        if ($source === 'paket' && $slug !== '') {
            $package = TryoutPackage::query()->where('slug', $slug)->first();
            if ($package !== null) {
                $list = $this->videoAccess->accessibleVideosForPackage($user, $package);
                if ($list->contains('id', $video->id)) {
                    return [
                        $list,
                        $package->name,
                        route('packages.show', $package),
                        ['sumber' => 'paket', 'ref' => $package->slug],
                    ];
                }
            }
        }

        if ($source === 'bundling' && $slug !== '') {
            $bundle = Bundle::query()->where('slug', $slug)->first();
            if ($bundle !== null) {
                $list = $this->videoAccess->accessibleVideosForBundle($user, $bundle);
                if ($list->contains('id', $video->id)) {
                    return [
                        $list,
                        $bundle->name,
                        route('bundles.show', $bundle),
                        ['sumber' => 'bundling', 'ref' => $bundle->slug],
                    ];
                }
            }
        }

        if ($source === 'kelas' && $slug !== '') {
            $offlineClass = OfflineClass::query()->where('slug', $slug)->first();
            if ($offlineClass !== null) {
                $list = $this->videoAccess->accessibleVideosForOfflineClass($user, $offlineClass);
                if ($list->contains('id', $video->id)) {
                    $back = \Illuminate\Support\Facades\Route::has('classes.show')
                        ? route('classes.show', $offlineClass)
                        : route('dashboard');

                    return [
                        $list,
                        $offlineClass->name,
                        $back,
                        ['sumber' => 'kelas', 'ref' => $offlineClass->slug],
                    ];
                }
            }
        }

        return [
            collect([$video]),
            'Video Pembelajaran',
            route('dashboard'),
            [],
        ];
    }
}
