@php
    $openGrantModal = $errors->hasAny(['email', 'package_id', 'access_days', 'note']);
@endphp

<x-admin.layout
    title="Hak Akses Peserta"
    subtitle="Kelola hak akses paket try out peserta, pemberian akses manual, dan pencabutan akses."
    description="Panel admin untuk mengelola hak akses paket try out peserta."
    active="entitlements"
>
    <x-slot:headerActions>
        <button
            type="button"
            data-modal-open="modal-grant-entitlement"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Beri Hak Akses</span>
        </button>
    </x-slot:headerActions>

    <div class="rounded-2xl border border-line bg-card p-4 sm:p-5">
        <form method="GET" action="{{ route('admin.entitlements.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-auth.input
                name="q"
                label="Cari peserta"
                placeholder="Nama atau email peserta"
                :value="$filters['q']"
            />

            <x-auth.select name="package_id" label="Paket">
                <option value="">Semua paket</option>
                @foreach ($packages as $package)
                    <option value="{{ $package->id }}" @selected((int) $filters['package_id'] === $package->id)>
                        {{ $package->name }}
                    </option>
                @endforeach
            </x-auth.select>

            <x-auth.select name="state" label="Status akses">
                <option value="">Semua status</option>
                <option value="active" @selected($filters['state'] === 'active')>Aktif</option>
                <option value="expired" @selected($filters['state'] === 'expired')>Berakhir</option>
                <option value="revoked" @selected($filters['state'] === 'revoked')>Dicabut</option>
            </x-auth.select>

            <div class="flex items-end gap-2">
                <x-auth.button :full-width="false" loading-text="Mencari...">
                    Terapkan
                </x-auth.button>
                <a
                    href="{{ route('admin.entitlements.index') }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    @if ($entitlements->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada data hak akses</p>
            <p class="mt-1 text-sm text-slate-body">Gunakan tombol Beri Hak Akses untuk memberikan akses paket secara manual.</p>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar hak akses peserta" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Peserta</th>
                        <th scope="col">Paket</th>
                        <th scope="col">Sumber</th>
                        <th scope="col">Masa Berlaku</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entitlements as $entitlement)
                        <tr>
                            <td>
                                <p class="font-semibold text-navy-ink">{{ $entitlement->user->name }}</p>
                                <p class="text-xs text-slate-muted">{{ $entitlement->user->email }}</p>
                            </td>
                            <td class="font-medium text-heading">
                                {{ $entitlement->package->name }}
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-body">
                                {{ $entitlement->source }}
                                @if ($entitlement->order)
                                    <a
                                        href="{{ route('admin.transactions.show', $entitlement->order) }}"
                                        class="mt-0.5 block font-mono text-[11px] font-semibold text-heading underline underline-offset-2"
                                    >
                                        {{ $entitlement->order->ref_client }}
                                    </a>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-muted tabular-nums">
                                <p>Mulai: {{ $entitlement->starts_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB</p>
                                <p class="mt-0.5">
                                    Berakhir: {{ $entitlement->ends_at ? $entitlement->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i').' WIB' : 'Selamanya' }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($entitlement->isActive())
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-0.5 text-xs font-semibold text-status-error-fg">
                                        {{ $entitlement->revoked_at ? 'Dicabut' : 'Berakhir' }}
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                @if ($entitlement->revoked_at === null)
                                    <form method="POST" action="{{ route('admin.entitlements.revoke', $entitlement) }}" data-loading-form>
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            data-submit-button
                                            data-loading-text="Mencabut..."
                                            class="inline-flex min-h-9 items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-3 py-1.5 text-xs font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                                        >
                                            <span data-button-label>Cabut Akses</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($entitlements->hasPages())
            <div>
                {{ $entitlements->links() }}
            </div>
        @endif
    @endif

    {{-- Modal Beri Hak Akses Manual --}}
    <dialog
        id="modal-grant-entitlement"
        closedby="any"
        aria-labelledby="modal-grant-entitlement-title"
        @if ($openGrantModal) data-auto-open="true" @endif
        class="progressio-modal m-auto w-[min(92vw,34rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
            <div>
                <h1 id="modal-grant-entitlement-title" class="font-display text-lg font-bold text-heading">
                    Beri Hak Akses Manual
                </h1>
                <p class="mt-0.5 text-xs text-slate-body">
                    Berikan akses paket secara langsung kepada peserta. Semua tindakan dicatat di audit log.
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

        <form method="POST" action="{{ route('admin.entitlements.grant') }}" data-loading-form class="space-y-4 p-6">
            @csrf

            <x-auth.input
                name="email"
                label="Email peserta"
                type="email"
                placeholder="peserta@contoh.id"
                required
            />

            <x-auth.select name="package_id" label="Paket" required>
                <option value="">Pilih paket</option>
                @foreach ($packages as $package)
                    <option value="{{ $package->id }}" @selected((string) old('package_id') === (string) $package->id)>
                        {{ $package->name }}
                    </option>
                @endforeach
            </x-auth.select>

            <x-auth.input
                name="access_days"
                label="Masa aktif khusus (hari)"
                type="number"
                min="1"
                placeholder="Ikuti pengaturan paket"
                hint="Kosongkan untuk mengikuti masa aktif bawaan paket."
            />

            <x-auth.input
                name="note"
                label="Catatan audit (opsional)"
                placeholder="Contoh: Kompensasi atau pembayaran manual"
            />

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <button
                    type="button"
                    data-modal-close
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
                <x-auth.button :full-width="false" loading-text="Memberikan akses...">
                    Berikan Akses Paket
                </x-auth.button>
            </div>
        </form>
    </dialog>
</x-admin.layout>
