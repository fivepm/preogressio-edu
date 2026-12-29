<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\TryoutPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageManagementController extends Controller
{
    public function index(): View
    {
        $packages = TryoutPackage::query()
            ->withCount(['orders', 'entitlements'])
            ->orderByDesc('created_at')
            ->get();

        return view('admin.packages.index', [
            'packages' => $packages,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePackage($request);

        $slug = $this->generateUniqueSlug($validated['slug'] ?: $validated['name']);

        $package = TryoutPackage::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'],
            'type' => $validated['type'],
            'price' => $validated['price'],
            'access_days' => $validated['access_days'],
            'status' => $validated['status'],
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
        ]);
    }

    public function update(Request $request, TryoutPackage $package): RedirectResponse
    {
        $validated = $this->validatePackage($request, $package);

        $before = $package->only(['name', 'slug', 'type', 'price', 'access_days', 'status']);
        $slug = $this->generateUniqueSlug($validated['slug'] ?: $validated['name'], $package->id);

        $package->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'],
            'type' => $validated['type'],
            'price' => $validated['price'],
            'access_days' => $validated['access_days'],
            'status' => $validated['status'],
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.updated',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: [
                'before' => $before,
                'after' => $package->only(['name', 'slug', 'type', 'price', 'access_days', 'status']),
            ],
        );

        return redirect()
            ->route('admin.packages.index')
            ->with('status', "Paket {$package->name} berhasil diperbarui.");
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
        $package->delete();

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
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'slug' => trim((string) $request->input('slug')),
            'description' => trim((string) $request->input('description')) ?: null,
            'access_days' => ($rawAccessDays === '' || $rawAccessDays === null) ? null : $rawAccessDays,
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
            'type' => ['required', Rule::in([TryoutPackage::TYPE_CPNS, TryoutPackage::TYPE_KEDINASAN])],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'status' => ['required', Rule::in([TryoutPackage::STATUS_DRAFT, TryoutPackage::STATUS_PUBLISHED])],
        ], [
            'name.required' => 'Nama paket wajib diisi.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'slug.unique' => 'Slug paket sudah digunakan.',
            'type.required' => 'Jenis paket wajib dipilih.',
            'type.in' => 'Jenis paket harus CPNS atau Sekolah Kedinasan.',
            'price.required' => 'Harga paket wajib diisi.',
            'price.integer' => 'Harga paket harus berupa angka bulat rupiah.',
            'price.min' => 'Harga paket tidak boleh negatif.',
            'access_days.integer' => 'Masa aktif harus berupa angka hari.',
            'access_days.min' => 'Masa aktif minimal 1 hari atau kosongkan untuk selamanya.',
            'status.required' => 'Status paket wajib dipilih.',
            'status.in' => 'Status paket harus draft atau published.',
        ]);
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
