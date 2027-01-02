<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\AuditLog;
use App\Models\Entitlement;
use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TryoutAkbarManagementController extends Controller
{
    public function index(): View
    {
        $akbars = TryoutAkbar::query()
            ->with('package:id,name,type,status')
            ->withCount([
                'entitlements as registrants_count' => fn ($q) => $q->whereNull('revoked_at'),
            ])
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.akbars.index', [
            'akbars' => $akbars,
        ]);
    }

    public function create(): View
    {
        $availablePackages = $this->availablePackagesQuery()->get(['id', 'name', 'type', 'status', 'is_akbar_only']);

        return view('admin.akbars.create', [
            'packages' => $availablePackages,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAkbar($request);

        $akbar = DB::transaction(function () use ($validated): TryoutAkbar {
            /** @var TryoutPackage $package */
            $package = TryoutPackage::query()->lockForUpdate()->findOrFail($validated['package_id']);
            $this->assertPackageExclusiveForAkbar($package);

            $package->forceFill([
                'is_akbar_only' => true,
                'is_open_for_sale' => false,
            ])->save();

            return TryoutAkbar::query()->create($validated);
        });

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'akbar.created',
            targetType: 'tryout_akbar',
            targetId: $akbar->id,
            metadata: [
                'name' => $akbar->name,
                'package_id' => $akbar->package_id,
                'starts_at' => $akbar->starts_at?->toIso8601String(),
                'ends_at' => $akbar->ends_at?->toIso8601String(),
                'price' => $akbar->price,
                'status' => $akbar->status,
            ],
        );

        return redirect()
            ->route('admin.akbars.index')
            ->with('status', "Try Out Akbar {$akbar->name} berhasil ditambahkan.");
    }

    public function show(Request $request, TryoutAkbar $akbar): View
    {
        $akbar->load('package:id,name,type,status');
        $search = trim((string) $request->query('q', ''));

        $totalRegistrants = Entitlement::query()
            ->where('tryout_akbar_id', $akbar->id)
            ->whereNull('revoked_at')
            ->count();

        $registrants = Entitlement::query()
            ->with(['user:id,name,email,phone', 'order:id,ref_client,amount,grand_total,promo_code,promo_discount,status'])
            ->where('tryout_akbar_id', $akbar->id)
            ->whereNull('revoked_at')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->whereHas('user', fn ($uq) => $uq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('order', fn ($oq) => $oq->where('promo_code', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $userIds = $registrants->getCollection()->pluck('user_id')->unique()->all();
        $attemptsByUserId = $userIds === []
            ? collect()
            : Attempt::query()
                ->where('package_id', $akbar->package_id)
                ->whereIn('user_id', $userIds)
                ->orderByDesc('id')
                ->get(['id', 'user_id', 'status', 'score_total', 'passed', 'finished_at'])
                ->unique('user_id')
                ->keyBy('user_id');

        return view('admin.akbars.show', [
            'akbar' => $akbar,
            'totalRegistrants' => $totalRegistrants,
            'registrants' => $registrants,
            'attemptsByUserId' => $attemptsByUserId,
            'search' => $search,
        ]);
    }

    public function edit(TryoutAkbar $akbar): View
    {
        $availablePackages = $this->availablePackagesQuery($akbar->package_id)
            ->get(['id', 'name', 'type', 'status', 'is_akbar_only']);

        $hasRegistrants = $akbar->entitlements()->whereNull('revoked_at')->exists();

        return view('admin.akbars.edit', [
            'akbar' => $akbar,
            'packages' => $availablePackages,
            'hasRegistrants' => $hasRegistrants,
        ]);
    }

    public function update(Request $request, TryoutAkbar $akbar): RedirectResponse
    {
        $hasRegistrants = $akbar->entitlements()->whereNull('revoked_at')->exists();
        $validated = $this->validateAkbar($request, $akbar);

        if ($hasRegistrants && (int) $validated['package_id'] !== (int) $akbar->package_id) {
            throw ValidationException::withMessages([
                'package_id' => 'Paket soal tidak dapat diubah karena Try Out Akbar ini sudah memiliki pendaftar.',
            ]);
        }

        $before = $akbar->only(['name', 'package_id', 'starts_at', 'ends_at', 'price', 'discount_amount', 'status']);

        DB::transaction(function () use ($akbar, $validated): void {
            /** @var TryoutPackage $package */
            $package = TryoutPackage::query()->lockForUpdate()->findOrFail($validated['package_id']);
            $this->assertPackageExclusiveForAkbar($package);

            $package->forceFill([
                'is_akbar_only' => true,
                'is_open_for_sale' => false,
            ])->save();

            $akbar->update($validated);
        });

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'akbar.updated',
            targetType: 'tryout_akbar',
            targetId: $akbar->id,
            metadata: [
                'before' => $before,
                'after' => $akbar->only(['name', 'package_id', 'starts_at', 'ends_at', 'price', 'discount_amount', 'status']),
            ],
        );

        return redirect()
            ->route('admin.akbars.index')
            ->with('status', "Try Out Akbar {$akbar->name} berhasil diperbarui.");
    }

    public function destroy(TryoutAkbar $akbar): RedirectResponse
    {
        if ($akbar->entitlements()->whereNull('revoked_at')->exists()) {
            return redirect()
                ->route('admin.akbars.index')
                ->with('error', 'Try Out Akbar yang sudah memiliki pendaftar tidak dapat dihapus.');
        }

        if ($akbar->orders()->exists()) {
            return redirect()
                ->route('admin.akbars.index')
                ->with('error', 'Try Out Akbar yang sudah memiliki riwayat transaksi tidak dapat dihapus.');
        }

        $name = $akbar->name;
        $id = $akbar->id;
        $akbar->delete();

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'akbar.deleted',
            targetType: 'tryout_akbar',
            targetId: $id,
            metadata: ['name' => $name],
        );

        return redirect()
            ->route('admin.akbars.index')
            ->with('status', "Try Out Akbar {$name} berhasil dihapus.");
    }

    private function availablePackagesQuery(?int $includePackageId = null)
    {
        return TryoutPackage::query()
            ->where(function ($q) use ($includePackageId): void {
                $q->whereDoesntHave('tryoutAkbar')
                    ->whereDoesntHave('bundles');

                if ($includePackageId !== null) {
                    $q->orWhere('id', $includePackageId);
                }
            })
            ->orderByDesc('status')
            ->orderBy('name');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAkbar(Request $request, ?TryoutAkbar $akbar = null): array
    {
        $displayTz = (string) config('progressio.display_timezone', 'Asia/Jakarta');
        $rawDiscount = $request->input('discount_amount');
        $rawSlug = trim((string) $request->input('slug', ''));

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'slug' => $rawSlug !== '' ? Str::slug($rawSlug) : ($akbar?->slug ?? $this->generateUniqueSlug((string) $request->input('name'))),
            'discount_amount' => ($rawDiscount === '' || $rawDiscount === null) ? 0 : $rawDiscount,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:170',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('tryout_akbars', 'slug')->ignore($akbar?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'package_id' => [
                'required',
                'integer',
                'exists:tryout_packages,id',
                Rule::unique('tryout_akbars', 'package_id')->ignore($akbar?->id),
            ],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'discount_amount' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'status' => ['required', Rule::in([TryoutAkbar::STATUS_DRAFT, TryoutAkbar::STATUS_PUBLISHED])],
        ], [
            'name.required' => 'Nama Try Out Akbar wajib diisi.',
            'package_id.required' => 'Paket soal Try Out Akbar wajib dipilih.',
            'package_id.unique' => 'Paket soal tersebut sudah digunakan oleh Try Out Akbar lain.',
            'starts_at.required' => 'Jadwal buka wajib diisi.',
            'ends_at.required' => 'Jadwal selesai wajib diisi.',
            'ends_at.after' => 'Jadwal selesai harus setelah jadwal buka.',
            'price.required' => 'Harga pendaftaran wajib diisi.',
            'discount_amount.lte' => 'Potongan harga tidak boleh melebihi harga pendaftaran.',
        ]);

        $package = TryoutPackage::query()->findOrFail($validated['package_id']);
        $this->assertPackageExclusiveForAkbar($package);

        if ($validated['status'] === TryoutAkbar::STATUS_PUBLISHED && ! $package->isPublished()) {
            throw ValidationException::withMessages([
                'status' => 'Paket soal harus sudah lengkap (110 soal) dan berstatus Terbit sebelum Try Out Akbar diterbitkan.',
            ]);
        }

        $validated['starts_at'] = Carbon::parse($validated['starts_at'], $displayTz)->setTimezone(config('app.timezone', 'UTC'));
        $validated['ends_at'] = Carbon::parse($validated['ends_at'], $displayTz)->setTimezone(config('app.timezone', 'UTC'));
        $validated['discount_amount'] = (int) ($validated['discount_amount'] ?? 0);

        return $validated;
    }

    private function assertPackageExclusiveForAkbar(TryoutPackage $package): void
    {
        if ($package->bundles()->exists()) {
            throw ValidationException::withMessages([
                'package_id' => 'Paket soal ini sudah tergabung dalam Paket Belajar sehingga tidak dapat dipakai untuk Try Out Akbar.',
            ]);
        }

        $questionIds = $package->questions()->pluck('questions.id')->all();
        if ($questionIds !== []) {
            $sharedExists = DB::table('package_question')
                ->whereIn('question_id', $questionIds)
                ->where('package_id', '!=', $package->id)
                ->exists();

            if ($sharedExists) {
                throw ValidationException::withMessages([
                    'package_id' => 'Paket soal ini memiliki soal yang juga dipakai di paket lain. Soal Try Out Akbar harus eksklusif.',
                ]);
            }
        }
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tryout-akbar';
        $slug = $base;
        $counter = 2;

        while (TryoutAkbar::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
