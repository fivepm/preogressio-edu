<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\OfflineClass;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\Video;
use App\Services\Bunny\BunnyStreamClient;
use App\Services\Bunny\BunnyStreamException;
use App\Services\Bunny\BunnyVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VideoManagementController extends Controller
{
    public function __construct(
        private readonly BunnyVideoService $videoService,
        private readonly BunnyStreamClient $bunnyClient,
    ) {}

    public function index(Request $request): View
    {
        $subtest = trim((string) $request->query('subtest', ''));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $videos = Video::query()
            ->with(['subMaterial'])
            ->withCount(['packages', 'bundles', 'offlineClasses'])
            ->when(in_array($subtest, SubMaterial::SUBTESTS, true), fn ($q) => $q->where('subtest', $subtest))
            ->when(in_array($status, [Video::STATUS_DRAFT, Video::STATUS_PUBLISHED], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.videos.index', [
            'videos' => $videos,
            'filters' => [
                'subtest' => $subtest,
                'status' => $status,
                'q' => $search,
            ],
            'bunnyConfigured' => $this->bunnyClient->isConfigured(),
        ]);
    }

    public function create(): View
    {
        return view('admin.videos.create', [
            'subMaterials' => SubMaterial::query()->orderBy('subtest')->orderBy('name')->get(),
            'packages' => TryoutPackage::query()->regular()->orderBy('name')->get(['id', 'name', 'status']),
            'bundles' => Bundle::query()->orderBy('name')->get(['id', 'name', 'status']),
            'offlineClasses' => OfflineClass::query()->orderByDesc('starts_at')->get(['id', 'name', 'status']),
            'bunnyConfigured' => $this->bunnyClient->isConfigured(),
        ]);
    }

    public function initUpload(Request $request): JsonResponse
    {
        $validated = $this->validateMetadata($request);

        try {
            $result = $this->videoService->initializeUpload(
                data: $validated,
                adminIdentifier: $this->adminIdentifier($request),
            );
        } catch (BunnyStreamException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }

        return response()->json([
            'video' => [
                'id' => $result['video']->id,
                'title' => $result['video']->title,
                'bunny_video_id' => $result['video']->bunny_video_id,
                'encoding_status' => $result['video']->encoding_status,
                'edit_url' => route('admin.videos.edit', $result['video']),
                'sync_url' => route('admin.videos.sync-status', $result['video']),
                'signature_url' => route('admin.videos.upload-signature', $result['video']),
            ],
            'upload' => $result['upload'],
        ], 201);
    }

    public function uploadSignature(Video $video): JsonResponse
    {
        try {
            $upload = $this->videoService->refreshUploadSignature($video);
        } catch (BunnyStreamException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }

        return response()->json([
            'upload' => $upload,
        ]);
    }

    public function syncStatus(Request $request, Video $video): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->videoService->syncFromBunny($video);
        } catch (BunnyStreamException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 502);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'video' => [
                    'id' => $updated->id,
                    'encoding_status' => $updated->encoding_status,
                    'encoding_status_label' => $updated->encodingStatusLabel(),
                    'encode_progress' => $updated->encode_progress,
                    'duration_seconds' => $updated->duration_seconds,
                    'formatted_duration' => $updated->formattedDuration(),
                    'can_be_published' => $updated->canBePublished(),
                ],
            ]);
        }

        return back()->with('status', "Status video \"{$updated->title}\" diperbarui: {$updated->encodingStatusLabel()} ({$updated->encode_progress}%).");
    }

    public function edit(Video $video): View
    {
        $video->load(['packages:id', 'bundles:id', 'offlineClasses:id']);

        return view('admin.videos.edit', [
            'video' => $video,
            'subMaterials' => SubMaterial::query()->orderBy('subtest')->orderBy('name')->get(),
            'packages' => TryoutPackage::query()->regular()->orderBy('name')->get(['id', 'name', 'status']),
            'bundles' => Bundle::query()->orderBy('name')->get(['id', 'name', 'status']),
            'offlineClasses' => OfflineClass::query()->orderByDesc('starts_at')->get(['id', 'name', 'status']),
            'selectedPackageIds' => $video->packages->pluck('id')->all(),
            'selectedBundleIds' => $video->bundles->pluck('id')->all(),
            'selectedClassIds' => $video->offlineClasses->pluck('id')->all(),
            'bunnyConfigured' => $this->bunnyClient->isConfigured(),
        ]);
    }

    public function update(Request $request, Video $video): RedirectResponse
    {
        $validated = $this->validateMetadata($request, includeStatus: true);

        $targetStatus = (string) ($validated['status'] ?? Video::STATUS_DRAFT);
        if ($targetStatus === Video::STATUS_PUBLISHED && ! $video->canBePublished()) {
            return back()
                ->withInput()
                ->withErrors([
                    'status' => 'Video hanya bisa diterbitkan setelah encoding di Bunny Stream selesai (status Siap).',
                ]);
        }

        DB::transaction(function () use ($video, $validated, $targetStatus, $request): void {
            $video->update([
                'subtest' => $validated['subtest'],
                'sub_material_id' => $validated['sub_material_id'] ?? null,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'status' => $targetStatus,
            ]);

            $this->videoService->syncRelations(
                video: $video,
                packageIds: $validated['package_ids'] ?? [],
                bundleIds: $validated['bundle_ids'] ?? [],
                offlineClassIds: $validated['offline_class_ids'] ?? [],
            );

            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: $this->adminIdentifier($request),
                action: 'video.updated',
                targetType: 'video',
                targetId: $video->id,
                metadata: [
                    'title' => $video->title,
                    'status' => $video->status,
                ],
            );
        });

        return redirect()
            ->route('admin.videos.edit', $video)
            ->with('status', 'Data video berhasil diperbarui.');
    }

    public function destroy(Request $request, Video $video): RedirectResponse
    {
        try {
            $this->videoService->deleteVideo($video, $this->adminIdentifier($request));
        } catch (BunnyStreamException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.videos.index')
            ->with('status', 'Video berhasil dihapus dari aplikasi dan Bunny Stream.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateMetadata(Request $request, bool $includeStatus = false): array
    {
        $rules = [
            'subtest' => ['required', 'string', Rule::in(SubMaterial::SUBTESTS)],
            'sub_material_id' => ['nullable', 'integer', 'exists:sub_materials,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'package_ids' => ['nullable', 'array'],
            'package_ids.*' => ['integer', 'exists:tryout_packages,id'],
            'bundle_ids' => ['nullable', 'array'],
            'bundle_ids.*' => ['integer', 'exists:bundles,id'],
            'offline_class_ids' => ['nullable', 'array'],
            'offline_class_ids.*' => ['integer', 'exists:offline_classes,id'],
        ];

        if ($includeStatus) {
            $rules['status'] = ['required', 'string', Rule::in([Video::STATUS_DRAFT, Video::STATUS_PUBLISHED])];
        }

        $validated = $request->validate($rules);

        if (! empty($validated['sub_material_id'])) {
            $subMaterial = SubMaterial::query()->find($validated['sub_material_id']);
            if ($subMaterial !== null && $subMaterial->subtest !== $validated['subtest']) {
                $validated['sub_material_id'] = null;
            }
        }

        $validated['package_ids'] = array_map('intval', $validated['package_ids'] ?? []);
        $validated['bundle_ids'] = array_map('intval', $validated['bundle_ids'] ?? []);
        $validated['offline_class_ids'] = array_map('intval', $validated['offline_class_ids'] ?? []);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        return $validated;
    }

    private function adminIdentifier(Request $request): string
    {
        return (string) ($request->session()->get('admin_username') ?: config('progressio.admin.username', 'admin'));
    }
}
