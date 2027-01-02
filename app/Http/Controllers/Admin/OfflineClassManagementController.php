<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ClassEnrollment;
use App\Models\OfflineClass;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\Video;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OfflineClassManagementController extends Controller
{
    public function __construct(
        private readonly EntitlementService $entitlementService,
    ) {}

    public function index(): View
    {
        $classes = OfflineClass::query()
            ->withCount([
                'packages',
                'videos',
                'enrollments as active_participants_count' => fn ($q) => $q->whereNull('revoked_at'),
            ])
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.classes.index', [
            'classes' => $classes,
        ]);
    }

    public function create(): View
    {
        return view('admin.classes.create', [
            'packages' => TryoutPackage::query()->regular()->orderBy('name')->get(['id', 'name', 'type', 'status']),
            'videos' => Video::query()->orderBy('sort_order')->orderBy('title')->get(['id', 'title', 'subtest', 'status', 'encoding_status']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateClass($request);

        $offlineClass = DB::transaction(function () use ($validated, $request): OfflineClass {
            $offlineClass = OfflineClass::query()->create([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated['description'],
                'location' => $validated['location'],
                'schedule' => $validated['schedule'],
                'quota' => $validated['quota'],
                'price' => $validated['price'],
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'group_url' => $validated['group_url'],
                'status' => $validated['status'],
            ]);

            $this->syncRelations($offlineClass, $validated['package_ids'], $validated['video_ids']);

            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: $this->adminIdentifier($request),
                action: 'offline_class.created',
                targetType: 'offline_class',
                targetId: $offlineClass->id,
                metadata: [
                    'name' => $offlineClass->name,
                    'quota' => $offlineClass->quota,
                    'price' => $offlineClass->price,
                ],
            );

            return $offlineClass;
        });

        return redirect()
            ->route('admin.classes.show', $offlineClass)
            ->with('status', "Kelas offline \"{$offlineClass->name}\" berhasil dibuat.");
    }

    public function show(Request $request, OfflineClass $offlineClass): View
    {
        $offlineClass->load(['packages:id,name,type,status', 'videos:id,title,subtest,status,encoding_status']);

        $search = trim((string) $request->query('q', ''));

        $enrollments = ClassEnrollment::query()
            ->with(['user:id,name,email,phone', 'order:id,ref_client,promo_code,grand_total,status'])
            ->where('offline_class_id', $offlineClass->id)
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('user', function ($uq) use ($search): void {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.classes.show', [
            'offlineClass' => $offlineClass,
            'enrollments' => $enrollments,
            'occupiedSeats' => $offlineClass->occupiedSeatsCount(),
            'remainingSeats' => $offlineClass->remainingSeats(),
            'search' => $search,
        ]);
    }

    public function edit(OfflineClass $offlineClass): View
    {
        $offlineClass->load(['packages:id', 'videos:id']);

        return view('admin.classes.edit', [
            'offlineClass' => $offlineClass,
            'packages' => TryoutPackage::query()->regular()->orderBy('name')->get(['id', 'name', 'type', 'status']),
            'videos' => Video::query()->orderBy('sort_order')->orderBy('title')->get(['id', 'title', 'subtest', 'status', 'encoding_status']),
            'selectedPackageIds' => $offlineClass->packages->pluck('id')->all(),
            'selectedVideoIds' => $offlineClass->videos->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, OfflineClass $offlineClass): RedirectResponse
    {
        $validated = $this->validateClass($request, $offlineClass);

        DB::transaction(function () use ($offlineClass, $validated, $request): void {
            $offlineClass->update([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated['description'],
                'location' => $validated['location'],
                'schedule' => $validated['schedule'],
                'quota' => $validated['quota'],
                'price' => $validated['price'],
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'group_url' => $validated['group_url'],
                'status' => $validated['status'],
            ]);

            $this->syncRelations($offlineClass, $validated['package_ids'], $validated['video_ids']);

            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: $this->adminIdentifier($request),
                action: 'offline_class.updated',
                targetType: 'offline_class',
                targetId: $offlineClass->id,
                metadata: [
                    'name' => $offlineClass->name,
                    'quota' => $offlineClass->quota,
                    'status' => $offlineClass->status,
                ],
            );
        });

        return redirect()
            ->route('admin.classes.show', $offlineClass)
            ->with('status', "Kelas offline \"{$offlineClass->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, OfflineClass $offlineClass): RedirectResponse
    {
        if ($offlineClass->enrollments()->exists() || $offlineClass->orders()->exists()) {
            return back()->with('error', 'Kelas yang sudah memiliki peserta atau transaksi tidak dapat dihapus.');
        }

        $id = $offlineClass->id;
        $name = $offlineClass->name;
        $offlineClass->delete();

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: $this->adminIdentifier($request),
            action: 'offline_class.deleted',
            targetType: 'offline_class',
            targetId: $id,
            metadata: ['name' => $name],
        );

        return redirect()
            ->route('admin.classes.index')
            ->with('status', "Kelas offline \"{$name}\" berhasil dihapus.");
    }

    public function addParticipant(Request $request, OfflineClass $offlineClass): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'ends_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'email.required' => 'Email peserta wajib diisi.',
            'email.email' => 'Format email peserta tidak valid.',
        ]);

        $user = User::query()->where('email', strtolower(trim($validated['email'])))->first();
        if ($user === null) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Akun peserta dengan email tersebut tidak ditemukan.']);
        }

        $customEndsAt = filled($validated['ends_at'] ?? null)
            ? Carbon::parse($validated['ends_at'])->endOfDay()
            : null;

        try {
            $this->entitlementService->enrollUserToOfflineClassByAdmin(
                user: $user,
                offlineClass: $offlineClass,
                adminIdentifier: $this->adminIdentifier($request),
                customEndsAt: $customEndsAt,
                note: $validated['note'] ?? null,
            );
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()
            ->route('admin.classes.show', $offlineClass)
            ->with('status', "Peserta {$user->name} berhasil ditambahkan ke kelas dan akses paket/video telah dibuka.");
    }

    public function extendEnrollment(Request $request, OfflineClass $offlineClass, ClassEnrollment $enrollment): RedirectResponse
    {
        abort_unless((int) $enrollment->offline_class_id === (int) $offlineClass->id, 404);

        $validated = $request->validate([
            'ends_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'ends_at.required' => 'Tanggal berakhir baru wajib diisi.',
        ]);

        $newEndsAt = Carbon::parse($validated['ends_at'])->endOfDay();

        try {
            $this->entitlementService->extendClassEnrollment(
                enrollment: $enrollment,
                newEndsAt: $newEndsAt,
                adminIdentifier: $this->adminIdentifier($request),
                note: $validated['note'] ?? null,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()
            ->route('admin.classes.show', $offlineClass)
            ->with('status', 'Masa akses peserta berhasil diperpanjang sampai '.$newEndsAt->translatedFormat('d M Y H:i').'.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateClass(Request $request, ?OfflineClass $offlineClass = null): array
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'slug' => $rawSlug !== '' ? Str::slug($rawSlug) : ($offlineClass?->slug ?? $this->generateUniqueSlug((string) $request->input('name'))),
            'description' => trim((string) $request->input('description')) ?: null,
            'location' => trim((string) $request->input('location')),
            'schedule' => trim((string) $request->input('schedule')),
            'group_url' => trim((string) $request->input('group_url')) ?: null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => [
                'required',
                'string',
                'max:180',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('offline_classes', 'slug')->ignore($offlineClass?->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:255'],
            'schedule' => ['required', 'string', 'max:255'],
            'quota' => ['required', 'integer', 'min:1', 'max:10000'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'group_url' => ['nullable', 'url:https', 'max:500'],
            'status' => ['required', Rule::in([OfflineClass::STATUS_DRAFT, OfflineClass::STATUS_PUBLISHED])],
            'package_ids' => ['nullable', 'array'],
            'package_ids.*' => ['integer', 'exists:tryout_packages,id'],
            'video_ids' => ['nullable', 'array'],
            'video_ids.*' => ['integer', 'exists:videos,id'],
        ], [
            'ends_at.after' => 'Tanggal selesai kelas harus setelah tanggal mulai.',
            'group_url.url' => 'Tautan grup harus berupa URL valid yang diawali https://.',
        ]);

        $validated['package_ids'] = array_values(array_unique(array_map('intval', $validated['package_ids'] ?? [])));
        $validated['video_ids'] = array_values(array_unique(array_map('intval', $validated['video_ids'] ?? [])));

        return $validated;
    }

    /**
     * @param  list<int>  $packageIds
     * @param  list<int>  $videoIds
     */
    private function syncRelations(OfflineClass $offlineClass, array $packageIds, array $videoIds): void
    {
        $pkgSync = [];
        foreach ($packageIds as $idx => $id) {
            $pkgSync[$id] = ['position' => $idx + 1];
        }
        $offlineClass->packages()->sync($pkgSync);

        $vidSync = [];
        foreach ($videoIds as $idx => $id) {
            $vidSync[$id] = ['sort_order' => $idx + 1];
        }
        $offlineClass->videos()->sync($vidSync);
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kelas-offline';
        $slug = $base;
        $counter = 2;

        while (OfflineClass::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function adminIdentifier(Request $request): string
    {
        return (string) ($request->session()->get('admin_username') ?: config('progressio.admin.username', 'admin'));
    }
}
