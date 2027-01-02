<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\TryoutPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BundleManagementController extends Controller
{
    public function index(): View
    {
        $bundles = Bundle::query()
            ->withCount(['packages', 'orders'])
            ->latest('id')
            ->get();

        return view('admin.bundles.index', [
            'bundles' => $bundles,
        ]);
    }

    public function create(): View
    {
        $packages = TryoutPackage::query()
            ->regular()
            ->orderByDesc('status')
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'status', 'price', 'discount_amount']);

        return view('admin.bundles.create', [
            'packages' => $packages,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBundle($request);
        $packageIds = $validated['package_ids'];
        unset($validated['package_ids']);

        $bundle = DB::transaction(function () use ($validated, $packageIds): Bundle {
            $bundle = Bundle::query()->create($validated);
            $bundle->packages()->sync($this->buildSyncPayload($packageIds));

            return $bundle;
        });

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'bundle.created',
            targetType: 'bundle',
            targetId: $bundle->id,
            metadata: [
                'name' => $bundle->name,
                'price' => $bundle->price,
                'discount_amount' => $bundle->discount_amount,
                'access_days' => $bundle->access_days,
                'status' => $bundle->status,
                'package_ids' => $packageIds,
            ],
        );

        return redirect()
            ->route('admin.bundles.index')
            ->with('status', "Paket belajar {$bundle->name} berhasil ditambahkan.");
    }

    public function edit(Bundle $bundle): View
    {
        $bundle->load('packages:id,name');

        $packages = TryoutPackage::query()
            ->regular()
            ->orderByDesc('status')
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'status', 'price', 'discount_amount']);

        return view('admin.bundles.edit', [
            'bundle' => $bundle,
            'packages' => $packages,
            'selectedPackageIds' => $bundle->packages->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, Bundle $bundle): RedirectResponse
    {
        $validated = $this->validateBundle($request, $bundle);
        $packageIds = $validated['package_ids'];
        unset($validated['package_ids']);

        $before = $bundle->only(['name', 'price', 'discount_amount', 'access_days', 'status', 'is_open_for_sale']);

        DB::transaction(function () use ($bundle, $validated, $packageIds): void {
            $bundle->update($validated);
            $bundle->packages()->sync($this->buildSyncPayload($packageIds));
        });

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'bundle.updated',
            targetType: 'bundle',
            targetId: $bundle->id,
            metadata: [
                'before' => $before,
                'after' => $bundle->only(['name', 'price', 'discount_amount', 'access_days', 'status', 'is_open_for_sale']),
                'package_ids' => $packageIds,
            ],
        );

        return redirect()
            ->route('admin.bundles.index')
            ->with('status', "Paket belajar {$bundle->name} berhasil diperbarui.");
    }

    public function toggleSale(Bundle $bundle): RedirectResponse
    {
        if (! $bundle->isPublished()) {
            return redirect()
                ->route('admin.bundles.index')
                ->with('error', 'Hanya paket belajar berstatus Terbit yang dapat dibuka atau ditutup penjualannya.');
        }

        $bundle->forceFill([
            'is_open_for_sale' => ! $bundle->is_open_for_sale,
        ])->save();

        $label = $bundle->is_open_for_sale ? 'dibuka kembali' : 'ditutup';

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'bundle.sale_toggled',
            targetType: 'bundle',
            targetId: $bundle->id,
            metadata: [
                'name' => $bundle->name,
                'is_open_for_sale' => $bundle->is_open_for_sale,
            ],
        );

        return redirect()
            ->route('admin.bundles.index')
            ->with('status', "Penjualan paket belajar {$bundle->name} berhasil {$label}.");
    }

    public function destroy(Bundle $bundle): RedirectResponse
    {
        if ($bundle->orders()->exists() || $bundle->entitlements()->exists()) {
            return redirect()
                ->route('admin.bundles.index')
                ->with('error', 'Paket belajar yang sudah memiliki transaksi atau hak akses tidak dapat dihapus. Tutup penjualannya saja.');
        }

        $name = $bundle->name;
        $id = $bundle->id;
        $bundle->delete();

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'bundle.deleted',
            targetType: 'bundle',
            targetId: $id,
            metadata: ['name' => $name],
        );

        return redirect()
            ->route('admin.bundles.index')
            ->with('status', "Paket belajar {$name} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBundle(Request $request, ?Bundle $bundle = null): array
    {
        $rawAccessDays = $request->input('access_days');
        $rawDiscount = $request->input('discount_amount');
        $rawSlug = trim((string) $request->input('slug', ''));

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'slug' => $rawSlug !== '' ? Str::slug($rawSlug) : ($bundle?->slug ?? $this->generateUniqueSlug((string) $request->input('name'))),
            'group_url' => trim((string) $request->input('group_url')) ?: null,
            'access_days' => ($rawAccessDays === '' || $rawAccessDays === null) ? null : $rawAccessDays,
            'discount_amount' => ($rawDiscount === '' || $rawDiscount === null) ? 0 : $rawDiscount,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:170',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('bundles', 'slug')->ignore($bundle?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'group_url' => ['nullable', 'url:https', 'max:500'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'discount_amount' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'status' => ['required', Rule::in([Bundle::STATUS_DRAFT, Bundle::STATUS_PUBLISHED])],
            'is_open_for_sale' => ['nullable', 'boolean'],
            'package_ids' => ['required', 'array', 'min:2'],
            'package_ids.*' => ['integer', 'distinct', 'exists:tryout_packages,id'],
        ], [
            'name.required' => 'Nama paket belajar wajib diisi.',
            'slug.unique' => 'Slug paket belajar sudah digunakan.',
            'price.required' => 'Harga bundling wajib diisi.',
            'discount_amount.lte' => 'Potongan harga tidak boleh melebihi harga bundling.',
            'package_ids.required' => 'Pilih minimal 2 paket try out untuk dimasukkan ke dalam bundling.',
            'package_ids.min' => 'Pilih minimal 2 paket try out untuk dimasukkan ke dalam bundling.',
            'group_url.url' => 'Tautan grup harus berupa URL valid yang diawali https://.',
        ]);

        $packageIds = array_values(array_unique(array_map('intval', $validated['package_ids'])));
        $selectedPackages = TryoutPackage::query()
            ->whereIn('id', $packageIds)
            ->get(['id', 'name', 'status', 'is_akbar_only']);

        if ($selectedPackages->contains(fn (TryoutPackage $pkg): bool => $pkg->isAkbarOnly())) {
            throw ValidationException::withMessages([
                'package_ids' => 'Paket soal khusus Try Out Akbar tidak dapat dimasukkan ke dalam Paket Belajar.',
            ]);
        }

        if (
            $validated['status'] === Bundle::STATUS_PUBLISHED
            && $selectedPackages->contains(fn (TryoutPackage $pkg): bool => ! $pkg->isPublished())
        ) {
            throw ValidationException::withMessages([
                'status' => 'Semua paket try out di dalam bundling harus berstatus Terbit sebelum bundling diterbitkan.',
            ]);
        }

        $validated['discount_amount'] = (int) ($validated['discount_amount'] ?? 0);
        $validated['package_ids'] = $packageIds;
        $validated['is_open_for_sale'] = $validated['status'] === Bundle::STATUS_PUBLISHED
            ? ($bundle === null ? true : $request->boolean('is_open_for_sale', true))
            : false;

        return $validated;
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'paket-belajar';
        $slug = $base;
        $counter = 2;

        while (Bundle::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * @param  list<int>  $packageIds
     * @return array<int, array{position: int}>
     */
    private function buildSyncPayload(array $packageIds): array
    {
        $sync = [];
        foreach (array_values($packageIds) as $index => $packageId) {
            $sync[$packageId] = ['position' => $index + 1];
        }

        return $sync;
    }
}
