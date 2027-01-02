<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\TryoutPackage;
use App\Services\PackageCompositionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PackageManagementController extends Controller
{
    public function __construct(
        private readonly PackageCompositionService $compositionService,
    ) {}

    public function index(): View
    {
        $packages = TryoutPackage::query()
            ->withCount([
                'orders',
                'orders as paid_orders_count' => fn ($q) => $q->where('status', Order::STATUS_PAID),
                'entitlements',
            ])
            ->orderByDesc('created_at')
            ->get();

        $summaries = [];
        $incompletePublishedPackages = [];

        foreach ($packages as $package) {
            $summary = $this->compositionService->summary($package);
            $summaries[$package->id] = $summary;

            if ($package->isPublished() && ! $summary['can_publish']) {
                $incompletePublishedPackages[] = [
                    'package' => $package,
                    'summary' => $summary,
                ];
            }
        }

        return view('admin.packages.index', [
            'packages' => $packages,
            'summaries' => $summaries,
            'incompletePublishedPackages' => $incompletePublishedPackages,
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePackage($request);
        $defaults = TryoutPackage::defaultPassingGrades($validated['type']);

        $slug = $this->generateUniqueSlug($validated['slug'] ?: $validated['name']);
        $thumbnailPath = $request->hasFile('thumbnail')
            ? $this->storeThumbnail($request->file('thumbnail'))
            : null;

        $package = TryoutPackage::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'],
            'thumbnail' => $thumbnailPath,
            'instructions' => $validated['instructions'],
            'group_url' => $validated['group_url'],
            'type' => $validated['type'],
            'passing_twk' => $validated['passing_twk'] ?? $defaults['passing_twk'],
            'passing_tiu' => $validated['passing_tiu'] ?? $defaults['passing_tiu'],
            'passing_tkp' => $validated['passing_tkp'] ?? $defaults['passing_tkp'],
            'price' => $validated['price'],
            'discount_amount' => $validated['discount_amount'] ?? 0,
            'access_days' => $validated['access_days'],
            'status' => $validated['status'],
            'is_open_for_sale' => $request->boolean('is_open_for_sale', true),
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.created',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: [
                'name' => $package->name,
                'price' => $package->price,
                'access_days' => $package->access_days,
                'passing_grades' => [
                    'twk' => $package->passing_twk,
                    'tiu' => $package->passing_tiu,
                    'tkp' => $package->passing_tkp,
                ],
                'status' => $package->status,
            ],
        );

        return redirect()
            ->route('admin.packages.index')
            ->with('status', "Paket {$package->name} berhasil dibuat.");
    }

    public function edit(TryoutPackage $package): View
    {
        return view('admin.packages.edit', [
            'package' => $package,
            'summary' => $this->compositionService->summary($package),
        ]);
    }

    public function update(Request $request, TryoutPackage $package): RedirectResponse
    {
        $validated = $this->validatePackage($request, $package);

        if (! $package->isPublished() && $validated['status'] === TryoutPackage::STATUS_PUBLISHED) {
            $summary = $this->compositionService->summary($package);
            if (! $summary['can_publish']) {
                throw ValidationException::withMessages([
                    'status' => 'Paket belum dapat diterbitkan: '.implode(' ', $summary['reasons']),
                ]);
            }
        }

        $defaults = TryoutPackage::defaultPassingGrades($validated['type']);
        $before = $package->only([
            'name',
            'slug',
            'type',
            'passing_twk',
            'passing_tiu',
            'passing_tkp',
            'price',
            'access_days',
            'status',
            'is_open_for_sale',
        ]);
        $slug = $this->generateUniqueSlug($validated['slug'] ?: $validated['name'], $package->id);
        $oldThumbnail = $package->thumbnail;
        $thumbnailPath = $oldThumbnail;
        $shouldDeleteOld = false;

        if ($request->boolean('remove_thumbnail') && $oldThumbnail) {
            $thumbnailPath = null;
            $shouldDeleteOld = true;
        }

        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $this->storeThumbnail($request->file('thumbnail'));
            if ($oldThumbnail) {
                $shouldDeleteOld = true;
            }
        }

        $package->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'],
            'thumbnail' => $thumbnailPath,
            'instructions' => $validated['instructions'],
            'group_url' => $validated['group_url'],
            'type' => $validated['type'],
            'passing_twk' => $validated['passing_twk'] ?? $package->passing_twk ?? $defaults['passing_twk'],
            'passing_tiu' => $validated['passing_tiu'] ?? $package->passing_tiu ?? $defaults['passing_tiu'],
            'passing_tkp' => $validated['passing_tkp'] ?? $package->passing_tkp ?? $defaults['passing_tkp'],
            'price' => $validated['price'],
            'discount_amount' => $validated['discount_amount'] ?? 0,
            'access_days' => $validated['access_days'],
            'status' => $validated['status'],
            'is_open_for_sale' => $request->has('is_open_for_sale')
                ? $request->boolean('is_open_for_sale')
                : ($package->is_open_for_sale ?? true),
        ]);

        if ($shouldDeleteOld) {
            $this->deleteThumbnail($oldThumbnail);
        }

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.updated',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: [
                'before' => $before,
                'after' => $package->only([
                    'name',
                    'slug',
                    'type',
                    'passing_twk',
                    'passing_tiu',
                    'passing_tkp',
                    'price',
                    'access_days',
                    'status',
                    'is_open_for_sale',
                ]),
            ],
        );

        return redirect()
            ->route('admin.packages.index')
            ->with('status', "Paket {$package->name} berhasil diperbarui.");
    }

    public function toggleSale(TryoutPackage $package): RedirectResponse
    {
        if (! $package->isPublished()) {
            return redirect()
                ->route('admin.packages.index')
                ->with('error', 'Hanya paket berstatus Terbit yang dapat ditutup atau dibuka kembali penjualannya.');
        }

        $nextState = ! $package->isOpenForSale();
        $package->update([
            'is_open_for_sale' => $nextState,
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: $nextState ? 'package.sale_reopened' : 'package.sale_closed',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: [
                'name' => $package->name,
                'is_open_for_sale' => $nextState,
            ],
        );

        $message = $nextState
            ? "Paket {$package->name} dibuka kembali untuk pembelian peserta baru."
            : "Paket {$package->name} ditutup untuk pembeli baru. Peserta yang sudah membeli tetap dapat mengaksesnya.";

        return redirect()
            ->route('admin.packages.index')
            ->with('status', $message);
    }

    public function destroy(TryoutPackage $package): RedirectResponse
    {
        if ($package->orders()->exists() || $package->entitlements()->exists()) {
            return redirect()
                ->route('admin.packages.index')
                ->with('error', 'Paket yang sudah memiliki transaksi atau hak akses tidak dapat dihapus. Ubah status menjadi draft.');
        }

        $name = $package->name;
        $id = $package->id;
        $thumbnail = $package->thumbnail;
        $package->delete();
        $this->deleteThumbnail($thumbnail);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.deleted',
            targetType: 'tryout_package',
            targetId: $id,
            metadata: ['name' => $name],
        );

        return redirect()
            ->route('admin.packages.index')
            ->with('status', "Paket {$name} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePackage(Request $request, ?TryoutPackage $package = null): array
    {
        $rawAccessDays = $request->input('access_days');
        $normalizeIntOrNull = static fn ($val) => ($val === '' || $val === null) ? null : $val;

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'slug' => trim((string) $request->input('slug')),
            'description' => trim((string) $request->input('description')) ?: null,
            'instructions' => trim((string) $request->input('instructions')) ?: null,
            'group_url' => trim((string) $request->input('group_url')) ?: null,
            'access_days' => $normalizeIntOrNull($rawAccessDays),
            'discount_amount' => $request->input('discount_amount') === '' || $request->input('discount_amount') === null ? 0 : $request->input('discount_amount'),
            'passing_twk' => $normalizeIntOrNull($request->input('passing_twk')),
            'passing_tiu' => $normalizeIntOrNull($request->input('passing_tiu')),
            'passing_tkp' => $normalizeIntOrNull($request->input('passing_tkp')),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('tryout_packages', 'slug')->ignore($package?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_thumbnail' => ['nullable', 'boolean'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'group_url' => ['nullable', 'url:https', 'max:500'],
            'type' => ['required', Rule::in([TryoutPackage::TYPE_CPNS, TryoutPackage::TYPE_KEDINASAN])],
            'passing_twk' => ['nullable', 'integer', 'min:0', 'max:150'],
            'passing_tiu' => ['nullable', 'integer', 'min:0', 'max:175'],
            'passing_tkp' => ['nullable', 'integer', 'min:0', 'max:225'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'discount_amount' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'status' => ['required', Rule::in([TryoutPackage::STATUS_DRAFT, TryoutPackage::STATUS_PUBLISHED])],
            'is_open_for_sale' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama paket wajib diisi.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'slug.unique' => 'Slug paket sudah digunakan.',
            'type.required' => 'Jenis paket wajib dipilih.',
            'type.in' => 'Jenis paket harus CPNS atau Sekolah Kedinasan.',
            'passing_twk.integer' => 'Ambang batas TWK harus berupa angka.',
            'passing_tiu.integer' => 'Ambang batas TIU harus berupa angka.',
            'passing_tkp.integer' => 'Ambang batas TKP harus berupa angka.',
            'price.required' => 'Harga paket wajib diisi.',
            'price.integer' => 'Harga paket harus berupa angka bulat rupiah.',
            'price.min' => 'Harga paket tidak boleh negatif.',
            'discount_amount.integer' => 'Potongan harga harus berupa angka bulat rupiah.',
            'discount_amount.min' => 'Potongan harga tidak boleh negatif.',
            'discount_amount.lte' => 'Potongan harga tidak boleh melebihi harga paket.',
            'access_days.integer' => 'Masa aktif harus berupa angka hari.',
            'access_days.min' => 'Masa aktif minimal 1 hari atau kosongkan untuk selamanya.',
            'status.required' => 'Status paket wajib dipilih.',
            'status.in' => 'Status paket harus draft atau published.',
            'group_url.url' => 'Tautan grup harus berupa URL valid yang diawali https://.',
            'thumbnail.image' => 'Thumbnail paket harus berupa file gambar.',
            'thumbnail.mimes' => 'Format thumbnail harus JPG, PNG, atau WebP.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 2 MB.',
        ]);
    }

    private function storeThumbnail(UploadedFile $file): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (! in_array($extension, ['jpg', 'png', 'webp'], true)) {
            $extension = 'png';
        }

        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $file->storeAs('package-thumbnails', $filename, ['disk' => 'local']);
    }

    private function deleteThumbnail(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'paket-tryout';
        }

        $slug = $base;
        $counter = 2;

        while (
            TryoutPackage::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
