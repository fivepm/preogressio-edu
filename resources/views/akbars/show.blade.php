@php
    $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
    $hasPayableMethods = ($paymentMethods['qris'] !== null) || ! empty($paymentMethods['va']);
@endphp

<x-user.layout
    title="{{ $akbar->name }}"
    description="{{ $akbar->description ?: 'Detail jadwal, pendaftaran, dan ujian Try Out Akbar.' }}"
    active="akbar"
    max-width="max-w-4xl"
>
    <div class="space-y-6">
        <div>
            <a
                href="{{ route('akbar.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-heading hover:underline"
            >
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Try Out Akbar</span>
            </a>
        </div>

        @if (session('status'))
            <x-auth.alert type="success">{{ session('status') }}</x-auth.alert>
        @endif
        @if (session('error'))
            <x-auth.alert type="error">{{ session('error') }}</x-auth.alert>
        @endif
        @if ($errors->any())
            <x-auth.alert type="error">{{ $errors->first() }}</x-auth.alert>
        @endif

        <section class="rounded-2xl border border-line bg-card p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-5 md:flex-row md:items-start md:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-heading">
                            {{ $akbar->scheduleStatusLabel() }}
                        </span>
                        <span class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-0.5 text-xs font-medium text-slate-muted tabular-nums">
                            1x Pengerjaan · Maks. {{ $durationMinutes }} Menit
                        </span>
                        @if ($isRegistered)
                            <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                Terdaftar
                            </span>
                        @endif
                    </div>

                    <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                        {{ $akbar->name }}
                    </h1>

                    @if ($akbar->description)
                        <p class="max-w-2xl text-sm leading-relaxed text-slate-body">
                            {{ $akbar->description }}
                        </p>
                    @endif
                </div>

                @if (! $isRegistered)
                    <div class="flex shrink-0 flex-col items-start gap-2 rounded-xl border border-line bg-mist p-4 md:min-w-60 md:items-end">
                        @if ($akbar->hasDiscount())
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-slate-muted line-through tabular-nums">{{ $akbar->formattedOriginalPrice() }}</span>
                                <span class="rounded bg-status-error-bg px-2 py-0.5 text-xs font-bold text-status-error-fg tabular-nums">-{{ $akbar->discountPercentage() }}%</span>
                            </div>
                        @endif
                        <p class="font-display text-2xl font-bold text-heading tabular-nums">
                            {{ $akbar->formattedPrice() }}
                        </p>

                        @if ($akbar->isRegistrationOpen())
                            @if ($akbar->isFree())
                                <form method="POST" action="{{ route('akbar.checkout', $akbar) }}" class="w-full" data-loading-form>
                                    @csrf
                                    <x-auth.button loading-text="Mendaftar...">
                                        Daftar Gratis
                                    </x-auth.button>
                                </form>
                            @else
                                <button
                                    type="button"
                                    data-modal-open="modal-checkout-akbar"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Daftar Sekarang
                                </button>
                            @endif
                        @else
                            <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-3 py-1 text-xs font-semibold text-status-error-fg">
                                Pendaftaran Ditutup
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 border-t border-line pt-5 sm:grid-cols-3">
                <div class="rounded-xl border border-line bg-mist p-3.5">
                    <p class="text-xs text-slate-muted">Jadwal Buka</p>
                    <p class="mt-1 text-sm font-bold text-heading tabular-nums">
                        {{ $akbar->starts_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB
                    </p>
                </div>
                <div class="rounded-xl border border-line bg-mist p-3.5">
                    <p class="text-xs text-slate-muted">Jadwal Selesai</p>
                    <p class="mt-1 text-sm font-bold text-heading tabular-nums">
                        {{ $akbar->ends_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB
                    </p>
                </div>
                <div class="rounded-xl border border-line bg-mist p-3.5">
                    <p class="text-xs text-slate-muted">Batas Pendaftaran</p>
                    <p class="mt-1 text-sm font-bold text-heading tabular-nums">
                        {{ $akbar->registrationClosesAt()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB
                    </p>
                </div>
            </div>

            {{-- Peringatan jika sisa waktu jadwal < 100 menit --}}
            @if ($isShortTimeWarning)
                <div class="mt-5 rounded-xl border border-gold bg-cream p-4 text-sm text-navy-ink">
                    <p class="font-semibold text-heading">
                        Peringatan: Sisa waktu jadwal kurang dari {{ $durationMinutes }} menit ({{ $remainingMinutes }} menit tersisa)
                    </p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-body">
                        Waktu ujian Try Out Akbar tidak dapat melewati jadwal selesai ({{ $akbar->ends_at->copy()->timezone($displayTz)->translatedFormat('H:i') }} WIB). Jika kamu mulai sekarang, timer akan berhenti otomatis saat jadwal berakhir.
                    </p>
                </div>
            @endif

            {{-- Aksi Pengerjaan / Hasil bagi Pendaftar --}}
            @if ($isRegistered)
                <div class="mt-5 space-y-4 border-t border-line pt-5">
                    @if ($activeAttempt !== null)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold bg-cream p-4">
                            <div>
                                <p class="text-sm font-bold text-heading">Ujian Sedang Berlangsung</p>
                                <p class="text-xs text-slate-body">Lanjutkan pengerjaan sebelum timer berakhir.</p>
                            </div>
                            <a
                                href="{{ route('exam.show', $activeAttempt) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                            >
                                Lanjutkan Ujian
                            </a>
                        </div>
                    @elseif ($finishedAttempt !== null)
                        <div class="space-y-3 rounded-xl border border-line bg-mist p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs text-slate-muted">Skor Try Out Akbar Kamu</p>
                                    <p class="font-display text-2xl font-bold text-heading tabular-nums">
                                        {{ $finishedAttempt->score_total }}
                                        <span class="ml-2 text-xs font-semibold {{ $finishedAttempt->passed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                            {{ $finishedAttempt->passed ? 'LULUS' : 'TIDAK LULUS' }}
                                        </span>
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2 text-xs text-slate-body tabular-nums">
                                    <span>TWK: <strong>{{ $finishedAttempt->score_twk }}</strong></span>
                                    <span>TIU: <strong>{{ $finishedAttempt->score_tiu }}</strong></span>
                                    <span>TKP: <strong>{{ $finishedAttempt->score_tkp }}</strong></span>
                                </div>
                            </div>

                            @if (! $resultsUnlocked)
                                <p class="text-xs text-slate-body">
                                    Pembahasan, KEY MASTER, dan Report akan terbuka otomatis setelah jadwal selesai pada
                                    <strong class="tabular-nums">{{ $akbar->ends_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB</strong>.
                                </p>
                            @endif

                            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                @if ($resultsUnlocked)
                                    <a
                                        href="{{ route('exam.report', $finishedAttempt) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                    >
                                        Lihat Report
                                    </a>
                                    <a
                                        href="{{ route('exam.review', $finishedAttempt) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                    >
                                        Lihat Pembahasan &amp; KEY MASTER
                                    </a>
                                @endif

                                @if (\Illuminate\Support\Facades\Route::has('leaderboard.akbar'))
                                    <a
                                        href="{{ route('leaderboard.akbar', $akbar) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                    >
                                        Lihat Leaderboard
                                    </a>
                                @endif
                            </div>
                        </div>
                    @elseif ($akbar->isOngoing() && $akbar->package !== null)
                        <form method="POST" action="{{ route('exam.start', $akbar->package) }}" data-loading-form>
                            @csrf
                            <x-auth.button :full-width="false" loading-text="Memulai ujian...">
                                Mulai Try Out Akbar
                            </x-auth.button>
                        </form>
                    @elseif ($akbar->hasNotStarted())
                        <div class="rounded-xl border border-line bg-mist p-4 text-sm text-slate-body">
                            Kamu sudah terdaftar. Tombol mulai ujian akan aktif saat jadwal dimulai pada
                            <strong class="text-heading tabular-nums">{{ $akbar->starts_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB</strong>.
                        </div>
                    @else
                        <div class="space-y-2 rounded-xl border border-line bg-mist p-4 text-sm text-slate-body">
                            <p>Jadwal Try Out Akbar sudah berakhir.</p>
                            @if (\Illuminate\Support\Facades\Route::has('leaderboard.akbar'))
                                <a
                                    href="{{ route('leaderboard.akbar', $akbar) }}"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Lihat Leaderboard Akhir
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </section>
    </div>

    {{-- Modal Checkout Akbar --}}
    @if (! $isRegistered && $akbar->isRegistrationOpen() && ! $akbar->isFree())
        <dialog
            id="modal-checkout-akbar"
            class="m-auto w-[min(92vw,30rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-2xl backdrop:bg-navy-dark/65"
        >
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <div>
                    <h2 class="font-display text-lg font-bold text-heading">Daftar Try Out Akbar</h2>
                    <p class="text-xs text-slate-muted">{{ $akbar->name }}</p>
                </div>
                <button
                    type="button"
                    data-modal-close
                    aria-label="Tutup modal"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
                >
                    &times;
                </button>
            </div>

            <form method="POST" action="{{ route('akbar.checkout', $akbar) }}" class="space-y-4 p-5" data-loading-form>
                @csrf

                @if ($paymentMethodsError)
                    <x-auth.alert type="error">{{ $paymentMethodsError }}</x-auth.alert>
                @endif

                <div class="space-y-2">
                    @if ($paymentMethods['qris'])
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-mist p-3.5">
                            <input type="radio" name="method" value="qris" checked class="h-4 w-4 text-navy focus:ring-gold">
                            <div>
                                <p class="text-sm font-bold text-heading">{{ $paymentMethods['qris']['name'] }}</p>
                                <p class="text-xs text-slate-muted">Bayar lebih mudah dari semua m-banking dan e-wallet</p>
                            </div>
                        </label>
                    @endif

                    @foreach ($paymentMethods['va'] as $bank)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-mist p-3.5">
                            <input
                                type="radio"
                                name="method"
                                value="va"
                                onclick="document.getElementById('akbar-bank-code').value='{{ $bank['bank_code'] }}'"
                                class="h-4 w-4 text-navy focus:ring-gold"
                            >
                            <div>
                                <p class="text-sm font-bold text-heading">{{ $bank['name'] }}</p>
                                <p class="text-xs text-slate-muted">Virtual Account {{ $bank['bank_code'] }}</p>
                            </div>
                        </label>
                    @endforeach
                    <input type="hidden" name="bank_code" id="akbar-bank-code" value="">
                </div>

                <div class="space-y-1.5">
                    <label for="akbar-promo-code" class="block text-xs font-semibold text-heading">Kode Promo / Voucher (opsional)</label>
                    <div class="flex gap-2">
                        <input
                            id="akbar-promo-code"
                            type="text"
                            name="promo_code"
                            placeholder="Masukkan kode promo"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm uppercase text-navy-ink focus:border-gold focus:outline-none"
                        >
                        <button
                            type="button"
                            id="btn-check-akbar-promo"
                            data-check-url="{{ route('akbar.promo.check', $akbar) }}"
                            class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-line px-3.5 text-xs font-semibold text-heading hover:bg-mist"
                        >
                            Pakai
                        </button>
                    </div>
                    <p id="akbar-promo-feedback" class="text-xs text-slate-muted"></p>
                </div>

                <div class="rounded-xl border border-line bg-mist p-3.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-muted">Total Bayar</span>
                        <span id="akbar-final-price" class="font-display text-lg font-bold text-heading tabular-nums">
                            {{ $akbar->formattedPrice() }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button
                        type="button"
                        data-modal-close
                        class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 text-sm font-semibold text-heading hover:bg-mist"
                    >
                        Batal
                    </button>
                    <x-auth.button :full-width="false" :disabled="! $hasPayableMethods" loading-text="Memproses...">
                        Lanjut Bayar
                    </x-auth.button>
                </div>
            </form>
        </dialog>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const btn = document.getElementById('btn-check-akbar-promo');
                if (!btn) return;
                const input = document.getElementById('akbar-promo-code');
                const feedback = document.getElementById('akbar-promo-feedback');
                const finalPrice = document.getElementById('akbar-final-price');
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                btn.addEventListener('click', async () => {
                    const code = (input?.value || '').trim();
                    if (!code) return;
                    feedback.textContent = 'Memeriksa kode promo...';
                    try {
                        const res = await fetch(btn.dataset.checkUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: JSON.stringify({ promo_code: code }),
                        });
                        const data = await res.json();
                        feedback.textContent = data.message || '';
                        if (data.valid && finalPrice) {
                            finalPrice.textContent = data.formatted_final_amount;
                        }
                    } catch {
                        feedback.textContent = 'Gagal memeriksa kode promo. Coba lagi.';
                    }
                });
            });
        </script>
    @endif
</x-user.layout>
