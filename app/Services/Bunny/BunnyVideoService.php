<?php

namespace App\Services\Bunny;

use App\Models\AuditLog;
use App\Models\Video;
use Illuminate\Support\Facades\DB;

class BunnyVideoService
{
    public function __construct(
        private readonly BunnyStreamClient $client,
    ) {}

    /**
     * Membuat objek video di Bunny Stream, menyimpan metadata awal sebagai draft,
     * dan mengembalikan tanda tangan upload TUS berbatas waktu.
     *
     * @param  array{
     *     subtest: string,
     *     sub_material_id?: int|null,
     *     title: string,
     *     description?: string|null,
     *     sort_order?: int,
     *     package_ids?: list<int>,
     *     bundle_ids?: list<int>,
     *     offline_class_ids?: list<int>
     * }  $data
     * @return array{video: Video, upload: array{tus_endpoint: string, library_id: string, video_id: string, expiration_time: int, signature: string}}
     */
    public function initializeUpload(array $data, string $adminIdentifier): array
    {
        $remote = $this->client->createVideo($data['title']);
        $bunnyVideoId = (string) $remote['guid'];

        $video = DB::transaction(function () use ($data, $bunnyVideoId, $adminIdentifier): Video {
            $video = Video::query()->create([
                'subtest' => $data['subtest'],
                'sub_material_id' => $data['sub_material_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'bunny_video_id' => $bunnyVideoId,
                'duration_seconds' => 0,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'encoding_status' => Video::ENCODING_UPLOADING,
                'encode_progress' => 0,
                'bunny_status_code' => 0,
                'status' => Video::STATUS_DRAFT,
            ]);

            $this->syncRelations(
                video: $video,
                packageIds: $data['package_ids'] ?? [],
                bundleIds: $data['bundle_ids'] ?? [],
                offlineClassIds: $data['offline_class_ids'] ?? [],
            );

            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: $adminIdentifier,
                action: 'video.created',
                targetType: 'video',
                targetId: $video->id,
                metadata: [
                    'title' => $video->title,
                    'bunny_video_id' => $video->bunny_video_id,
                ],
            );

            return $video;
        });

        $upload = $this->client->generateUploadSignature($video->bunny_video_id);

        return [
            'video' => $video,
            'upload' => $upload,
        ];
    }

    /**
     * @return array{tus_endpoint: string, library_id: string, video_id: string, expiration_time: int, signature: string}
     */
    public function refreshUploadSignature(Video $video): array
    {
        return $this->client->generateUploadSignature($video->bunny_video_id);
    }

    /**
     * Selalu mengambil status terbaru dari Bunny Stream API (sumber kebenaran) dan memperbarui record lokal.
     */
    public function syncFromBunny(Video $video): Video
    {
        $remote = $this->client->getVideo($video->bunny_video_id);

        $statusCode = isset($remote['status']) ? (int) $remote['status'] : null;
        $encodeProgress = isset($remote['encodeProgress'])
            ? max(0, min(100, (int) $remote['encodeProgress']))
            : (int) $video->encode_progress;
        $durationSeconds = isset($remote['length'])
            ? max(0, (int) round((float) $remote['length']))
            : (int) $video->duration_seconds;

        $encodingStatus = $this->mapBunnyStatusCode($statusCode);

        if ($encodingStatus === Video::ENCODING_READY && $encodeProgress < 100 && $statusCode === 3) {
            $encodeProgress = 100;
        }

        $video->forceFill([
            'encoding_status' => $encodingStatus,
            'encode_progress' => $encodeProgress,
            'bunny_status_code' => $statusCode,
            'duration_seconds' => $durationSeconds,
        ])->save();

        return $video->fresh() ?? $video;
    }

    /**
     * Memproses webhook Bunny Stream tanpa mempercayai isi payload mentah:
     * wajib memverifikasi ulang ke API Bunny Stream.
     *
     * @param  array<string, mixed>  $payload
     * @return array{http_status: int, status: string, message: string}
     */
    public function handleWebhook(array $payload): array
    {
        $libraryId = trim((string) ($payload['VideoLibraryId'] ?? ''));
        $videoGuid = trim((string) ($payload['VideoGuid'] ?? ''));

        if ($libraryId === '' || $videoGuid === '') {
            return [
                'http_status' => 400,
                'status' => 'invalid',
                'message' => 'Payload webhook tidak lengkap.',
            ];
        }

        $configuredLibrary = $this->client->libraryId();
        if ($configuredLibrary === '' || $libraryId !== $configuredLibrary) {
            return [
                'http_status' => 403,
                'status' => 'rejected',
                'message' => 'VideoLibraryId tidak cocok.',
            ];
        }

        $video = Video::query()->where('bunny_video_id', $videoGuid)->first();
        if ($video === null) {
            return [
                'http_status' => 200,
                'status' => 'ignored',
                'message' => 'Video tidak ditemukan di database lokal.',
            ];
        }

        try {
            $updated = $this->syncFromBunny($video);
        } catch (BunnyStreamException $exception) {
            return [
                'http_status' => 502,
                'status' => 'sync_failed',
                'message' => $exception->getMessage(),
            ];
        }

        return [
            'http_status' => 200,
            'status' => 'synced',
            'message' => "Status video diperbarui menjadi {$updated->encoding_status}.",
        ];
    }

    /**
     * @param  list<int>  $packageIds
     * @param  list<int>  $bundleIds
     * @param  list<int>  $offlineClassIds
     */
    public function syncRelations(Video $video, array $packageIds, array $bundleIds, array $offlineClassIds): void
    {
        $sortOrder = (int) $video->sort_order;

        $video->packages()->sync(
            collect($packageIds)->unique()->mapWithKeys(fn (int $id) => [$id => ['sort_order' => $sortOrder]])->all()
        );

        $video->bundles()->sync(
            collect($bundleIds)->unique()->mapWithKeys(fn (int $id) => [$id => ['sort_order' => $sortOrder]])->all()
        );

        $video->offlineClasses()->sync(
            collect($offlineClassIds)->unique()->mapWithKeys(fn (int $id) => [$id => ['sort_order' => $sortOrder]])->all()
        );
    }

    public function deleteVideo(Video $video, string $adminIdentifier): void
    {
        $this->client->deleteVideo($video->bunny_video_id);

        DB::transaction(function () use ($video, $adminIdentifier): void {
            $videoId = $video->id;
            $title = $video->title;
            $bunnyId = $video->bunny_video_id;

            $video->delete();

            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: $adminIdentifier,
                action: 'video.deleted',
                targetType: 'video',
                targetId: $videoId,
                metadata: [
                    'title' => $title,
                    'bunny_video_id' => $bunnyId,
                ],
            );
        });
    }

    public function mapBunnyStatusCode(?int $statusCode): string
    {
        return match ($statusCode) {
            3, 4 => Video::ENCODING_READY,
            5, 8 => Video::ENCODING_FAILED,
            1, 2, 7 => Video::ENCODING_PROCESSING,
            default => Video::ENCODING_UPLOADING,
        };
    }
}
