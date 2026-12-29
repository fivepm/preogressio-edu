@php
    $openCreateModal = $errors->any() && old('_form') === 'create_promo_code';
    $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
@endphp

<x-admin.layout
    title="Kode Promo"
    subtitle="Atur kode promo diskon, peruntukan produk, batas pemakaian, dan masa berlaku."
    description="Panel admin untuk mengelola kode promo diskon."
    active="promo-codes"
>
    <x-slot:headerActions>
        <button
            type="button"
            data-modal-open="modal-create-promo-code"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Kode Promo</span>
        </button>
    </x-slot:headerActions>

    <div class="rounded-2xl border border-line bg-card p-4">
        <form method="GET" action="{{ route('admin.promo-codes.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <x-auth.input
                name="q"
                label="Cari kode / nama promo"
                placeholder="Contoh: SKDHEMAT"
                :value="$filters['q']"
            />

            <x-auth.select name="scope" label="Peruntukan">
                <option value="">Semua peruntukan</option>
                @foreach ($scopes as $scopeKey => $scopeLabel)
                    <option value="{{ $scopeKey }}" @selected($filters['scope'] === $scopeKey)>
                        {{ $scopeLabel }}
                    </option>
                @endforeach
            </x-auth.select>

            <div class="flex items-end gap-2">
                <x-auth.button :full-width="false" loading-text="Mencari...">
                    Terapkan
                </x-auth.button>
                <a
                    href="{{ route('admin.promo-codes.index') }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    @if ($promoCodes->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada kode promo</p>
            <p class="mt-1 text-sm text-slate-body">Buat kode promo baru untuk memberikan diskon khusus kepada peserta.</p>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar kode promo" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Kode &amp; Nama</th>
                        <th scope="col">Peruntukan</th>
                        <th scope="col">Diskon</th>
                        <th scope="col">Pemakaian</th>
                        <th scope="col">Masa Berlaku</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($promoCodes as $promo)
                        <tr>
                            <td class="min-w-44">
                                <code class="rounded bg-mist px-2 py-0.5 text-xs font-bold text-heading">{{ $promo->code }}</code>
                                <p class="mt-1 text-xs font-medium text-navy-ink">{{ $promo->name }}</p>
                            </td>
                            <td class="whitespace-nowrap text-xs">
                                <span class="inline-flex items-center rounded-md border border-line bg-mist px-2 py-0.5 font-semibold text-heading">
                                    {{ $promo->scopeLabel() }}
                                </span>
                                @if ($promo->targetPackage)
                                    <p class="mt-1 text-[11px] text-slate-muted">
                                        Khusus: {{ $promo->targetPackage->name }}
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs">
                                <p class="font-bold text-navy-ink tabular-nums">{{ $promo->discountLabel() }}</p>
                                @if ($promo->min_purchase > 0)
                                    <p class="mt-0.5 text-[11px] text-slate-muted tabular-nums">
                                        Min. Rp {{ number_format($promo->min_purchase, 0, ',', '.') }}
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-body tabular-nums">
                                {{ $promo->used_orders_count }}{{ $promo->usage_limit ? " / {$promo->usage_limit}" : ' / ∞' }}
                                @if ($promo->per_user_limit)
                                    <p class="mt-0.5 text-[11px] text-slate-muted">Maks. {{ $promo->per_user_limit }}/peserta</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-muted tabular-nums">
                                @if ($promo->starts_at || $promo->ends_at)
                                    <p>{{ $promo->starts_at ? $promo->starts_at->copy()->timezone($displayTz)->format('d M Y H:i') : 'Sekarang' }}</p>
                                    <p class="mt-0.5">s/d {{ $promo->ends_at ? $promo->ends_at->copy()->timezone($displayTz)->format('d M Y H:i') : 'Tanpa batas' }}</p>
                                @else
                                    Selamanya
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($promo->is_active)
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-0.5 text-xs font-semibold text-status-error-fg">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('admin.promo-codes.edit', $promo) }}"
                                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Ubah
                                    </a>

                                    <form method="POST" action="{{ route('admin.promo-codes.toggle', $promo) }}" data-loading-form>
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            data-submit-button
                                            data-loading-text="Memproses..."
                                            class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                        >
                                            <span data-button-label>{{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                        </button>
                                    </form>

                                    @if ($promo->orders_count === 0)
                                        <form method="POST" action="{{ route('admin.promo-codes.destroy', $promo) }}" data-loading-form>
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                data-submit-button
                                                data-loading-text="Menghapus..."
                                                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-3 py-1.5 text-xs font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                                            >
                                                <span data-button-label>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Modal Tambah Kode Promo --}}
    <dialog
        id="modal-create-promo-code"
        closedby="any"
        aria-labelledby="modal-create-promo-code-title"
        @if ($openCreateModal) data-auto-open="true" @endif
        class="progressio-modal m-auto max-h-[90svh] w-[min(94vw,38rem)] overflow-y-auto rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-line bg-card px-6 py-4">
            <div>
                <h1 id="modal-create-promo-code-title" class="font-display text-lg font-bold text-heading">
                    Tambah Kode Promo
                </h1>
                <p class="mt-0.5 text-xs text-slate-body">
                    Atur kode promo, peruntukan produk, jenis potongan, dan batas pemakaian.
                </p>
            </div>
            <button
                type="button"
                data-modal-close
                aria-label="Tutup dialog"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.promo-codes.store') }}" data-loading-form class="space-y-4 p-6">
            @csrf
            <input type="hidden" name="_form" value="create_promo_code">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="code"
                    label="Kode promo"
                    placeholder="Contoh: SKDHEMAT20"
                    hint="Huruf kapital, angka, tanda hubung (-), atau garis bawah (_)."
                    required
                />
                <x-auth.input
                    name="name"
                    label="Nama promo"
                    placeholder="Contoh: Promo Pembukaan Batch 1"
                    required
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.select name="target_scope" label="Peruntukan promo" required>
                    @foreach ($scopes as $scopeKey => $scopeLabel)
                        <option value="{{ $scopeKey }}" @selected(old('target_scope', 'tryout_package') === $scopeKey)>
                            {{ $scopeLabel }}
                        </option>
                    @endforeach
                </x-auth.select>

                <x-auth.select name="target_package_id" label="Khusus paket tertentu (opsional)">
                    <option value="">Semua paket try out</option>
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}" @selected((string) old('target_package_id') === (string) $pkg->id)>
                            {{ $pkg->name }}
                        </option>
                    @endforeach
                </x-auth.select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-auth.select name="discount_type" label="Jenis potongan" required>
                    <option value="nominal" @selected(old('discount_type', 'nominal') === 'nominal')>Nominal (Rp)</option>
                    <option value="percent" @selected(old('discount_type') === 'percent')>Persentase (%)</option>
                </x-auth.select>

                <x-auth.input
                    name="discount_value"
                    label="Nilai potongan"
                    type="number"
                    min="1"
                    step="1"
                    placeholder="Contoh: 15000 atau 20"
                    required
                />

                <x-auth.input
                    name="max_discount"
                    label="Maks. potongan (khusus %)"
                    type="number"
                    min="1"
                    step="1"
                    placeholder="Opsional"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-auth.input
                    name="min_purchase"
                    label="Min. pembelian (Rp)"
                    type="number"
                    min="0"
                    step="1"
                    value="0"
                />
                <x-auth.input
                    name="usage_limit"
                    label="Kuota total (opsional)"
                    type="number"
                    min="1"
                    step="1"
                    placeholder="Tanpa batas"
                />
                <x-auth.input
                    name="per_user_limit"
                    label="Batas per peserta"
                    type="number"
                    min="1"
                    step="1"
                    value="1"
                    placeholder="Tanpa batas"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="starts_at"
                    label="Mulai berlaku (WIB, opsional)"
                    type="datetime-local"
                />
                <x-auth.input
                    name="ends_at"
                    label="Berakhir pada (WIB, opsional)"
                    type="datetime-local"
                />
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <button
                    type="button"
                    data-modal-close
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
                <x-auth.button :full-width="false" loading-text="Menyimpan promo...">
                    Simpan Kode Promo
                </x-auth.button>
            </div>
        </form>
    </dialog>
</x-admin.layout>
