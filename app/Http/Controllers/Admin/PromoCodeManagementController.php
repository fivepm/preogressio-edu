<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\TryoutPackage;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromoCodeManagementController extends Controller
{
    public function index(Request $request): View
    {
        $scope = trim((string) $request->query('scope', ''));
        $search = trim((string) $request->query('q', ''));

        $promoCodes = PromoCode::query()
            ->with('targetPackage:id,name')
            ->withCount([
                'orders',
                'orders as used_orders_count' => fn ($q) => $q->whereIn('status', [
                    Order::STATUS_PAID,
                    Order::STATUS_PENDING,
                    Order::STATUS_NEEDS_REVIEW,
                ]),
            ])
            ->when($scope !== '' && array_key_exists($scope, PromoCode::SCOPES), fn ($q) => $q->where('target_scope', $scope))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        $packages = TryoutPackage::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.promo-codes.index', [
            'promoCodes' => $promoCodes,
            'packages' => $packages,
            'scopes' => PromoCode::SCOPES,
            'filters' => [
                'scope' => $scope,
                'q' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePromo($request);

        $promo = PromoCode::query()->create($validated);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'promo_code.created',
            targetType: 'promo_code',
            targetId: $promo->id,
            metadata: $promo->only(['code', 'name', 'target_scope', 'discount_type', 'discount_value']),
        );

        return redirect()
            ->route('admin.promo-codes.index')
            ->with('status', "Kode promo {$promo->code} berhasil dibuat.");
    }

    public function edit(PromoCode $promoCode): View
    {
        $packages = TryoutPackage::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.promo-codes.edit', [
            'promoCode' => $promoCode,
            'packages' => $packages,
            'scopes' => PromoCode::SCOPES,
        ]);
    }

    public function update(Request $request, PromoCode $promoCode): RedirectResponse
    {
        $validated = $this->validatePromo($request, $promoCode);
        $before = $promoCode->only(['code', 'name', 'target_scope', 'discount_type', 'discount_value', 'is_active']);

        $promoCode->update($validated);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'promo_code.updated',
            targetType: 'promo_code',
            targetId: $promoCode->id,
            metadata: [
                'before' => $before,
                'after' => $promoCode->only(['code', 'name', 'target_scope', 'discount_type', 'discount_value', 'is_active']),
            ],
        );

        return redirect()
            ->route('admin.promo-codes.index')
            ->with('status', "Kode promo {$promoCode->code} berhasil diperbarui.");
    }

    public function toggleActive(PromoCode $promoCode): RedirectResponse
    {
        $promoCode->forceFill([
            'is_active' => ! $promoCode->is_active,
        ])->save();

        $label = $promoCode->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'promo_code.toggled',
            targetType: 'promo_code',
            targetId: $promoCode->id,
            metadata: ['code' => $promoCode->code, 'is_active' => $promoCode->is_active],
        );

        return redirect()
            ->route('admin.promo-codes.index')
            ->with('status', "Kode promo {$promoCode->code} berhasil {$label}.");
    }

    public function destroy(PromoCode $promoCode): RedirectResponse
    {
        if ($promoCode->orders()->exists()) {
            return redirect()
                ->route('admin.promo-codes.index')
                ->with('error', "Kode promo {$promoCode->code} sudah pernah digunakan di transaksi sehingga tidak dapat dihapus. Nonaktifkan saja.");
        }

        $code = $promoCode->code;
        $id = $promoCode->id;
        $promoCode->delete();

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'promo_code.deleted',
            targetType: 'promo_code',
            targetId: $id,
            metadata: ['code' => $code],
        );

        return redirect()
            ->route('admin.promo-codes.index')
            ->with('status', "Kode promo {$code} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePromo(Request $request, ?PromoCode $promoCode = null): array
    {
        $nullIfEmpty = static fn ($val) => ($val === '' || $val === null) ? null : $val;
        $displayTz = (string) config('progressio.display_timezone', 'Asia/Jakarta');

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'name' => trim((string) $request->input('name')),
            'target_package_id' => $nullIfEmpty($request->input('target_package_id')),
            'max_discount' => $nullIfEmpty($request->input('max_discount')),
            'min_purchase' => ($request->input('min_purchase') === '' || $request->input('min_purchase') === null) ? 0 : $request->input('min_purchase'),
            'usage_limit' => $nullIfEmpty($request->input('usage_limit')),
            'per_user_limit' => $nullIfEmpty($request->input('per_user_limit')),
            'starts_at' => $nullIfEmpty($request->input('starts_at')),
            'ends_at' => $nullIfEmpty($request->input('ends_at')),
        ]);

        $discountType = (string) $request->input('discount_type', PromoCode::TYPE_NOMINAL);
        $maxValue = $discountType === PromoCode::TYPE_PERCENT ? 100 : 100000000;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('promo_codes', 'code')->ignore($promoCode?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'target_scope' => ['required', Rule::in(array_keys(PromoCode::SCOPES))],
            'target_package_id' => ['nullable', 'integer', 'exists:tryout_packages,id'],
            'discount_type' => ['required', Rule::in([PromoCode::TYPE_NOMINAL, PromoCode::TYPE_PERCENT])],
            'discount_value' => ['required', 'integer', 'min:1', "max:{$maxValue}"],
            'max_discount' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'min_purchase' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.required' => 'Kode promo wajib diisi.',
            'code.regex' => 'Kode promo hanya boleh huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'code.unique' => 'Kode promo sudah digunakan.',
            'name.required' => 'Nama promo wajib diisi.',
            'target_scope.required' => 'Peruntukan promo wajib dipilih.',
            'discount_value.required' => 'Nilai potongan promo wajib diisi.',
            'discount_value.min' => 'Nilai potongan minimal 1.',
            'discount_value.max' => $discountType === PromoCode::TYPE_PERCENT
                ? 'Persentase diskon maksimal 100%.'
                : 'Nilai potongan terlalu besar.',
            'ends_at.after' => 'Tanggal berakhir harus setelah tanggal mulai.',
        ]);

        if ($validated['target_scope'] !== PromoCode::SCOPE_TRYOUT_PACKAGE) {
            $validated['target_package_id'] = null;
        }

        if ($validated['discount_type'] !== PromoCode::TYPE_PERCENT) {
            $validated['max_discount'] = null;
        }

        $validated['starts_at'] = $validated['starts_at']
            ? Carbon::parse($validated['starts_at'], $displayTz)->setTimezone(config('app.timezone', 'UTC'))
            : null;
        $validated['ends_at'] = $validated['ends_at']
            ? Carbon::parse($validated['ends_at'], $displayTz)->setTimezone(config('app.timezone', 'UTC'))
            : null;
        $validated['is_active'] = $promoCode === null
            ? true
            : $request->boolean('is_active', true);

        return $validated;
    }
}
