<x-admin.layout
    title="Export PDF Paket Soal"
    subtitle="Unduh atau cetak naskah paket soal yang sudah berstatus Terbit dalam format PDF, dengan pilihan materi dan pembahasan."
    description="Halaman khusus admin untuk export PDF paket soal try out terbit."
    active="package-exports"
>
    <x-auth.alert type="info">
        <p class="font-semibold">Panduan Export PDF</p>
        <p class="mt-1 text-xs">
            Hanya paket berstatus <strong>Terbit</strong> (baik yang masih dibuka maupun yang sudah ditutup pembeliannya) yang tampil di sini.
            Klik tombol <strong>Cetak / Export PDF</strong> untuk memilih materi (TWK, TIU, TKP) dan opsi dengan/tanpa pembahasan.
            Aktifkan opsi <strong>Background graphics</strong> pada dialog cetak browser agar warna badge dan kotak pembahasan ikut tercetak rapi.
        </p>
    </x-auth.alert>

    @if ($packages->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada paket soal yang terbit</p>
            <p class="mt-1 text-sm text-slate-body">
                Terbitkan minimal satu paket try out terlebih dahulu di menu Paket Try Out agar dapat diexport ke PDF.
            </p>
            <div class="mt-5">
                <a
                    href="{{ route('admin.packages.index') }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                >
                    Buka Menu Paket Try Out
                </a>
            </div>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar paket terbit siap export PDF" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Paket Try Out</th>
                        <th scope="col">Jenis &amp; Ambang</th>
                        <th scope="col">Komposisi Soal</th>
                        <th scope="col">Status Penjualan</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($packages as $package)
                        @php
                            $pkgSummary = $summaries[$package->id] ?? null;
                            $twkCount = (int) ($pkgSummary['counts']['twk'] ?? 0);
                            $tiuCount = (int) ($pkgSummary['counts']['tiu'] ?? 0);
                            $tkpCount = (int) ($pkgSummary['counts']['tkp'] ?? 0);
                        @endphp
                        <tr>
                            <td class="min-w-60">
                                <p class="font-semibold text-heading">{{ $package->name }}</p>
                                @if ($package->description)
                                    <p class="mt-0.5 line-clamp-2 max-w-md text-xs text-slate-muted">
                                        {{ $package->description }}
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border border-line bg-mist px-2 py-0.5 text-xs font-semibold text-navy-ink">
                                    {{ $package->typeLabel() }}
                                </span>
                                <p class="mt-1 text-xs text-slate-muted tabular-nums">
                                    {{ $package->passing_twk }}/{{ $package->passing_tiu }}/{{ $package->passing_tkp }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($pkgSummary)
                                    <p class="text-xs font-semibold text-navy-ink tabular-nums">
                                        {{ $pkgSummary['counts']['total'] }} soal
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-muted tabular-nums">
                                        TWK {{ $twkCount }} · TIU {{ $tiuCount }} · TKP {{ $tkpCount }}
                                    </p>
                                @else
                                    <span class="text-xs text-slate-muted tabular-nums">{{ $package->questions_count }} soal</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($package->isOpenForSale())
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Dijual
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-status-warning-border bg-status-warning-bg px-2.5 py-0.5 text-xs font-semibold text-status-warning-fg">
                                        Ditutup
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <button
                                    type="button"
                                    data-open-export-modal
                                    data-export-url="{{ route('admin.package-exports.show', $package) }}"
                                    data-package-name="{{ $package->name }}"
                                    data-count-twk="{{ $twkCount }}"
                                    data-count-tiu="{{ $tiuCount }}"
                                    data-count-tkp="{{ $tkpCount }}"
                                    class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-navy px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <polyline points="6 9 6 2 18 2 18 9"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                        <rect width="12" height="8" x="6" y="14"/>
                                    </svg>
                                    <span>Cetak / Export PDF</span>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Modal Pengaturan Cetak / Export PDF --}}
    <dialog
        id="modal-export-pdf"
        aria-labelledby="modal-export-pdf-title"
        class="progressio-modal m-auto w-[min(94vw,32rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-2xl"
    >
        <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
            <div class="min-w-0">
                <h2 id="modal-export-pdf-title" class="font-display text-base font-bold text-heading">
                    Pengaturan Export PDF
                </h2>
                <p id="export-modal-package-name" class="mt-0.5 truncate text-xs font-semibold text-slate-muted">
                    -
                </p>
            </div>
            <button
                type="button"
                data-modal-close
                aria-label="Tutup modal"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form
            id="export-pdf-modal-form"
            method="GET"
            action="#"
            target="_blank"
            class="space-y-5 p-5"
        >
            <input type="hidden" name="autoprint" value="1">

            {{-- Pilihan Materi --}}
            <fieldset class="space-y-2.5">
                <legend class="text-sm font-semibold text-navy-ink">
                    Pilih Materi yang Dicetak
                </legend>

                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface px-3.5 py-2.5 transition-colors hover:bg-mist">
                    <span class="flex items-center gap-2.5">
                        <input
                            type="checkbox"
                            name="subtests[]"
                            value="twk"
                            checked
                            data-export-subtest-checkbox
                            class="h-4 w-4 rounded border-line"
                        >
                        <span class="text-sm font-semibold text-heading">TWK · Tes Wawasan Kebangsaan</span>
                    </span>
                    <span id="export-modal-count-twk" class="rounded-md bg-mist px-2 py-0.5 text-xs font-bold text-navy-ink tabular-nums">
                        0 soal
                    </span>
                </label>

                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface px-3.5 py-2.5 transition-colors hover:bg-mist">
                    <span class="flex items-center gap-2.5">
                        <input
                            type="checkbox"
                            name="subtests[]"
                            value="tiu"
                            checked
                            data-export-subtest-checkbox
                            class="h-4 w-4 rounded border-line"
                        >
                        <span class="text-sm font-semibold text-heading">TIU · Tes Intelegensia Umum</span>
                    </span>
                    <span id="export-modal-count-tiu" class="rounded-md bg-mist px-2 py-0.5 text-xs font-bold text-navy-ink tabular-nums">
                        0 soal
                    </span>
                </label>

                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface px-3.5 py-2.5 transition-colors hover:bg-mist">
                    <span class="flex items-center gap-2.5">
                        <input
                            type="checkbox"
                            name="subtests[]"
                            value="tkp"
                            checked
                            data-export-subtest-checkbox
                            class="h-4 w-4 rounded border-line"
                        >
                        <span class="text-sm font-semibold text-heading">TKP · Tes Karakteristik Pribadi</span>
                    </span>
                    <span id="export-modal-count-tkp" class="rounded-md bg-mist px-2 py-0.5 text-xs font-bold text-navy-ink tabular-nums">
                        0 soal
                    </span>
                </label>

                <p id="export-modal-subtest-error" class="hidden text-xs font-semibold text-status-error-fg">
                    Pilih minimal satu materi untuk dicetak.
                </p>
            </fieldset>

            {{-- Pilihan Pembahasan --}}
            <fieldset class="space-y-2.5">
                <legend class="text-sm font-semibold text-navy-ink">
                    Format Dokumen
                </legend>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-surface px-3.5 py-2.5 transition-colors hover:bg-mist">
                    <input
                        type="radio"
                        name="mode"
                        value="questions"
                        checked
                        class="mt-0.5 h-4 w-4"
                    >
                    <span>
                        <span class="block text-sm font-semibold text-heading">Tanpa Pembahasan (Soal Saja)</span>
                        <span class="block text-xs text-slate-muted">Hanya mencetak naskah soal dan pilihan jawaban A sampai E.</span>
                    </span>
                </label>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-surface px-3.5 py-2.5 transition-colors hover:bg-mist">
                    <input
                        type="radio"
                        name="mode"
                        value="with_explanation"
                        class="mt-0.5 h-4 w-4"
                    >
                    <span>
                        <span class="block text-sm font-semibold text-heading">Dengan Pembahasan &amp; Kunci Jawaban</span>
                        <span class="block text-xs text-slate-muted">Menyertakan kunci jawaban TWK/TIU, poin TKP, pembahasan, dan KEY MASTER.</span>
                    </span>
                </label>
            </fieldset>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <button
                    type="button"
                    data-modal-close
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect width="12" height="8" x="6" y="14"/>
                    </svg>
                    <span>Cetak / Simpan PDF</span>
                </button>
            </div>
        </form>
    </dialog>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('modal-export-pdf');
            const form = document.getElementById('export-pdf-modal-form');
            const nameEl = document.getElementById('export-modal-package-name');
            const countTwkEl = document.getElementById('export-modal-count-twk');
            const countTiuEl = document.getElementById('export-modal-count-tiu');
            const countTkpEl = document.getElementById('export-modal-count-tkp');
            const errorEl = document.getElementById('export-modal-subtest-error');
            if (!modal || !form) return;

            const checkboxes = Array.from(form.querySelectorAll('[data-export-subtest-checkbox]'));

            const clearError = () => errorEl?.classList.add('hidden');
            checkboxes.forEach((cb) => cb.addEventListener('change', clearError));

            document.querySelectorAll('[data-open-export-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    form.action = btn.dataset.exportUrl || '#';
                    if (nameEl) nameEl.textContent = btn.dataset.packageName || '-';
                    if (countTwkEl) countTwkEl.textContent = `${btn.dataset.countTwk || 0} soal`;
                    if (countTiuEl) countTiuEl.textContent = `${btn.dataset.countTiu || 0} soal`;
                    if (countTkpEl) countTkpEl.textContent = `${btn.dataset.countTkp || 0} soal`;

                    checkboxes.forEach((cb) => {
                        cb.checked = true;
                    });
                    const defaultMode = form.querySelector('input[name="mode"][value="questions"]');
                    if (defaultMode) defaultMode.checked = true;
                    clearError();

                    if (!modal.open) {
                        modal.showModal();
                    }
                });
            });

            form.addEventListener('submit', (event) => {
                const anyChecked = checkboxes.some((cb) => cb.checked);
                if (!anyChecked) {
                    event.preventDefault();
                    errorEl?.classList.remove('hidden');
                    return;
                }
                window.setTimeout(() => {
                    if (modal.open) modal.close();
                }, 100);
            });
        });
    </script>
</x-admin.layout>
