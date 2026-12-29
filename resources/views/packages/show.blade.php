<x-auth.layout
    title="{{ $package->name }}"
    description="Detail paket try out SKD, petunjuk persiapan, dan riwayat nilai terbaru."
    max-width="max-w-4xl"
>
    <x-slot:headerActions>
        <a
            href="{{ route('dashboard') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Dashboard
        </a>
        <a
            href="{{ route('packages.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Katalog Paket
        </a>
        <a
            href="{{ route('orders.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Transaksi
        </a>
    </x-slot:headerActions>

    <div class="space-y-6">
        @if (session('status'))
            <x-auth.alert type="success">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        @if (session('error'))
            <x-auth.alert type="error">
                {{ session('error') }}
            </x-auth.alert>
        @endif

        @if ($errors->any())
            <x-auth.alert type="error">
                {{ $errors->first() }}
            </x-auth.alert>
        @endif

        <x-auth.card title="{{ $package->name }}" subtitle="{{ $package->typeLabel() }} | {{ $package->accessLabel() }}">
            @if ($package->description)
                <p class="mb-5 text-sm leading-relaxed text-slate-body">
                    {{ $package->description }}
                </p>
            @endif

            {{-- Ringkasan Paket --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-line bg-mist p-4">
                    <p class="text-xs font-medium text-slate-muted">Durasi dan Soal</p>
                    <p class="mt-1 font-display text-lg font-bold text-heading tabular-nums">
                        {{ $durationMinutes }} Menit
                    </p>
                    <p class="mt-0.5 text-xs text-slate-muted tabular-nums">
                        110 soal (30 TWK, 35 TIU, 45 TKP)
                    </p>
                </div>

                <div class="rounded-xl border border-line bg-mist p-4">
                    <p class="text-xs font-medium text-slate-muted">Ambang Batas</p>
                    <p class="mt-1 font-display text-lg font-bold text-heading tabular-nums">
                        {{ $package->passing_twk }} / {{ $package->passing_tiu }} / {{ $package->passing_tkp }}
                    </p>
                    <p class="mt-0.5 text-xs text-slate-muted">
                        TWK / TIU / TKP ({{ $package->typeLabel() }})
                    </p>
                </div>

                <div class="rounded-xl border border-line bg-mist p-4">
                    <p class="text-xs font-medium text-slate-muted">
                        {{ $activeEntitlement !== null ? 'Masa Akses Kamu' : 'Harga Paket' }}
                    </p>
                    @if ($activeEntitlement !== null)
                        <p class="mt-1 font-display text-lg font-bold text-status-success-fg">
                            Aktif
                        </p>
                        <p class="mt-0.5 text-xs text-slate-muted">
                            @if ($activeEntitlement->ends_at)
                                Hingga {{ $activeEntitlement->ends_at->translatedFormat('d M Y H:i') }}
                            @else
                                Akses selamanya
                            @endif
                        </p>
                    @else
                        <p class="mt-1 font-display text-lg font-bold text-heading tabular-nums">
                            {{ $package->formattedPrice() }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-muted">
                            {{ $package->accessLabel() }}
                        </p>
                    @endif
                </div>
            </div>

            @if ($activeEntitlement !== null || $activeAttempt !== null)
                {{-- Status akses & aksi utama ujian --}}
                @if ($activeAttempt !== null)
                    <div class="mt-6 rounded-xl border border-gold bg-cream p-4 sm:p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-bold text-heading">
                                    Pengerjaan #{{ $activeAttempt->number }} sedang berlangsung
                                </p>
                                <p class="mt-1 text-xs text-slate-body tabular-nums">
                                    Batas waktu server: {{ $activeAttempt->deadline_at->translatedFormat('d M Y H:i:s') }}
                                    (sisa sekitar {{ max(1, (int) ceil($activeAttempt->remainingSeconds() / 60)) }} menit).
                                </p>
                                @if ($activeEntitlement === null)
                                    <p class="mt-1 text-xs text-slate-muted">
                                        Masa akses paket sudah berakhir, tetapi pengerjaan yang sudah dimulai tetap dapat kamu selesaikan.
                                    </p>
                                @endif
                            </div>

                            <a
                                href="{{ route('exam.show', $activeAttempt) }}"
                                class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                            >
                                Lanjutkan Ujian
                            </a>
                        </div>
                    </div>
                @elseif ($activeEntitlement !== null)
                    <div class="mt-6 rounded-xl border border-status-success-border bg-status-success-bg p-4 text-sm text-status-success-fg">
                        <p class="font-semibold">Akses paket kamu sudah aktif.</p>
                        <p class="mt-1">
                            Berlaku sejak {{ $activeEntitlement->starts_at->translatedFormat('d M Y H:i') }}
                            @if ($activeEntitlement->ends_at)
                                hingga {{ $activeEntitlement->ends_at->translatedFormat('d M Y H:i') }}.
                            @else
                                (akses selamanya).
                            @endif
                        </p>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        @if ($packageReady)
                            <form method="POST" action="{{ route('exam.start', $package) }}" data-loading-form>
                                @csrf
                                <x-auth.button :full-width="false" loading-text="Menyiapkan ujian...">
                                    {{ $latestFinishedAttempt !== null ? 'Ulangi Ujian' : 'Mulai Ujian' }}
                                </x-auth.button>
                            </form>
                        @else
                            <div class="w-full rounded-xl border border-line bg-mist p-4 text-sm text-slate-body">
                                Soal untuk paket ini sedang dilengkapi oleh tim soal (belum mencapai 110 soal siap pakai).
                            </div>
                        @endif

                        @if (filled($package->group_url))
                            <a
                                href="{{ $package->group_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-line bg-surface px-5 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                Join Grup
                            </a>
                        @endif
                    </div>
                @endif

                {{-- Kotak Persiapan / Petunjuk --}}
                <div class="mt-6 rounded-xl border border-line bg-mist p-5">
                    <h2 class="font-display text-base font-bold text-heading">
                        Persiapan dan Petunjuk Ujian
                    </h2>
                    @if (filled($package->instructions))
                        <div class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-slate-body">
                            {{ $package->instructions }}
                        </div>
                    @else
                        <ul class="mt-2.5 list-disc space-y-1.5 pl-5 text-sm leading-relaxed text-slate-body">
                            <li>Total soal berjumlah 110 butir (30 TWK, 35 TIU, 45 TKP) dengan waktu pengerjaan {{ $durationMinutes }} menit.</li>
                            <li>Penilaian TWK dan TIU: benar bernilai 5, salah atau kosong bernilai 0. Penilaian TKP: bernilai 1 sampai 5 sesuai opsi, kosong bernilai 0.</li>
                            <li>Jawaban tersimpan otomatis setiap kali kamu memilih opsi. Timer berjalan di server dan ujian dikumpulkan otomatis saat waktu habis.</li>
                            <li>Jika berpindah perangkat saat ujian berlangsung, pengerjaan dilanjutkan dari posisi dan sisa waktu terakhir.</li>
                        </ul>
                    @endif
                </div>
            @elseif ($package->isFree())
                <form method="POST" action="{{ route('packages.checkout', $package) }}" data-loading-form class="mt-6">
                    @csrf
                    <x-auth.button loading-text="Mengaktifkan akses...">
                        Aktifkan Akses Gratis Sekarang
                    </x-auth.button>
                </form>
            @else
                <div class="mt-6 space-y-4">
                    @php
                        $onlyQris = empty($paymentMethods['va']) && $paymentMethods['qris'] !== null;
                    @endphp

                    <h2 class="font-display text-base font-bold text-heading">
                        {{ $onlyQris ? 'Metode Pembayaran' : 'Pilih Metode Pembayaran' }}
                    </h2>

                    @if ($paymentMethodsError)
                        <x-auth.alert type="error">
                            {{ $paymentMethodsError }}
                        </x-auth.alert>
                    @else
                        <form method="POST" action="{{ route('packages.checkout', $package) }}" data-loading-form class="space-y-4">
                            @csrf

                            @if (! empty($paymentMethods['va']))
                                <div class="space-y-2.5">
                                    <p class="text-xs font-semibold text-slate-muted">Virtual Account</p>
                                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                        @foreach ($paymentMethods['va'] as $bank)
                                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface p-3.5 transition-colors hover:bg-mist">
                                                <span class="flex items-center gap-3">
                                                    <input
                                                        type="radio"
                                                        name="payment_choice"
                                                        value="va:{{ $bank['bank_code'] }}"
                                                        data-method-radio
                                                        data-method="va"
                                                        data-bank-code="{{ $bank['bank_code'] }}"
                                                        class="h-4 w-4 accent-navy"
                                                        @checked(old('method') === 'va' && old('bank_code') === $bank['bank_code'])
                                                    >
                                                    <span class="text-sm font-semibold text-navy-ink">
                                                        {{ $bank['name'] }}
                                                    </span>
                                                </span>
                                                @if ($bank['admin_fee'] !== null)
                                                    <span class="text-xs font-medium text-slate-muted tabular-nums">
                                                        +Rp {{ number_format($bank['admin_fee'], 0, ',', '.') }}
                                                    </span>
                                                @endif
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($paymentMethods['qris'] !== null)
                                <div class="space-y-2.5">
                                    @if (! $onlyQris)
                                        <p class="text-xs font-semibold text-slate-muted">QRIS</p>
                                    @endif
                                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface p-3.5 transition-colors hover:bg-mist">
                                        <span class="flex items-center gap-3">
                                            <input
                                                type="radio"
                                                name="payment_choice"
                                                value="qris"
                                                data-method-radio
                                                data-method="qris"
                                                data-bank-code=""
                                                class="h-4 w-4 accent-navy"
                                                @checked($onlyQris || old('method') === 'qris')
                                            >
                                            <span class="text-sm font-semibold text-navy-ink">
                                                {{ $paymentMethods['qris']['name'] }}
                                            </span>
                                        </span>
                                        @if ($paymentMethods['qris']['admin_fee'] !== null)
                                            <span class="text-xs font-medium text-slate-muted tabular-nums">
                                                +Rp {{ number_format($paymentMethods['qris']['admin_fee'], 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-xs font-medium text-slate-muted">
                                                Semua e-wallet dan m-banking
                                            </span>
                                        @endif
                                    </label>
                                </div>
                            @endif

                            <input type="hidden" name="method" id="checkout-method" value="{{ old('method', $onlyQris ? 'qris' : '') }}">
                            <input type="hidden" name="bank_code" id="checkout-bank-code" value="{{ old('bank_code', '') }}">

                            @if (empty($paymentMethods['va']) && $paymentMethods['qris'] === null)
                                <x-auth.alert type="info">
                                    Belum ada metode pembayaran aktif dari penyedia pembayaran.
                                </x-auth.alert>
                            @else
                                <x-auth.button loading-text="Membuat tagihan...">
                                    {{ $onlyQris ? 'Bayar dengan QRIS' : 'Lanjut ke Pembayaran' }}
                                </x-auth.button>
                            @endif
                        </form>
                    @endif
                </div>
            @endif
        </x-auth.card>

        {{-- Kartu Nilai Terbaru & Riwayat Tersimpan --}}
        @if ($latestFinishedAttempt !== null)
            @php($latestSnap = $latestFinishedAttempt->snapshotPackage())
            <x-auth.card
                title="Nilai Terbaru"
                subtitle="Pengerjaan #{{ $latestFinishedAttempt->number }} selesai pada {{ $latestFinishedAttempt->finished_at?->translatedFormat('d M Y H:i') }}"
            >
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-baseline gap-3">
                        <span class="font-display text-4xl font-bold text-heading tabular-nums">
                            {{ $latestFinishedAttempt->score_total }}
                        </span>
                        <span class="text-sm text-slate-muted tabular-nums">/ 550</span>
                        @if ($latestFinishedAttempt->passed)
                            <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-1 text-xs font-bold text-status-success-fg">
                                LULUS
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-1 text-xs font-bold text-status-error-fg">
                                TIDAK LULUS
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        <a
                            href="{{ route('exam.result', $latestFinishedAttempt) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                        >
                            Detail Perolehan
                        </a>
                        <a
                            href="{{ route('exam.review', $latestFinishedAttempt) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                        >
                            Pembahasan
                        </a>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-3 gap-3">
                    @foreach ([
                        ['label' => 'TWK', 'score' => $latestFinishedAttempt->score_twk, 'pass' => (int) ($latestSnap['passing_twk'] ?? $package->passing_twk), 'max' => 150],
                        ['label' => 'TIU', 'score' => $latestFinishedAttempt->score_tiu, 'pass' => (int) ($latestSnap['passing_tiu'] ?? $package->passing_tiu), 'max' => 175],
                        ['label' => 'TKP', 'score' => $latestFinishedAttempt->score_tkp, 'pass' => (int) ($latestSnap['passing_tkp'] ?? $package->passing_tkp), 'max' => 225],
                    ] as $sub)
                        @php($subOk = $sub['score'] >= $sub['pass'])
                        <div class="rounded-xl border border-line bg-mist p-3.5">
                            <p class="text-xs font-semibold text-slate-muted">{{ $sub['label'] }}</p>
                            <p class="mt-1 font-display text-xl font-bold text-heading tabular-nums">
                                {{ $sub['score'] }}
                            </p>
                            <p class="mt-0.5 text-xs tabular-nums {{ $subOk ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                Ambang {{ $sub['pass'] }} ({{ $subOk ? 'Terpenuhi' : 'Belum' }})
                            </p>
                        </div>
                    @endforeach
                </div>

                @if ($finishedAttempts->count() > 1)
                    <div class="mt-6 border-t border-line pt-4">
                        <h3 class="font-display text-sm font-bold text-heading">
                            Riwayat Pengerjaan Tersimpan
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-muted">
                            Sistem menyimpan pengerjaan pertama dan 2 pengerjaan selesai terakhir.
                        </p>
                        <div class="mt-3 space-y-2">
                            @foreach ($finishedAttempts as $hist)
                                <div class="flex flex-col gap-2 rounded-xl border border-line bg-mist px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-navy-ink tabular-nums">
                                            Pengerjaan #{{ $hist->number }}
                                        </span>
                                        @if ($hist->number === 1)
                                            <span class="rounded bg-surface px-2 py-0.5 text-xs font-semibold text-slate-muted border border-line">
                                                Pertama
                                            </span>
                                        @endif
                                        <span class="text-xs text-slate-muted tabular-nums">
                                            Total {{ $hist->score_total }} (TWK {{ $hist->score_twk }}, TIU {{ $hist->score_tiu }}, TKP {{ $hist->score_tkp }})
                                        </span>
                                        <span class="text-xs font-bold {{ $hist->passed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                            {{ $hist->passed ? 'LULUS' : 'TIDAK LULUS' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-3 text-xs font-semibold">
                                        <a href="{{ route('exam.result', $hist) }}" class="text-heading underline underline-offset-2">
                                            Hasil
                                        </a>
                                        <a href="{{ route('exam.review', $hist) }}" class="text-heading underline underline-offset-2">
                                            Pembahasan
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-auth.card>
        @endif
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const methodInput = document.getElementById('checkout-method');
                const bankInput = document.getElementById('checkout-bank-code');
                const radios = document.querySelectorAll('[data-method-radio]');
                if (!methodInput || !bankInput || radios.length === 0) return;

                const syncFromRadio = (radio) => {
                    methodInput.value = radio.dataset.method || '';
                    bankInput.value = radio.dataset.bankCode || '';
                };

                radios.forEach((radio) => {
                    if (radio.checked) syncFromRadio(radio);
                    radio.addEventListener('change', () => syncFromRadio(radio));
                });
            });
        </script>
    @endpush
</x-auth.layout>
