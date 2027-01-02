<x-user.layout
    :title="$offlineClass->name"
    :description="$offlineClass->description ?: 'Detail Kelas Offline Progressio Edu Solutions.'"
    active="classes"
    max-width="max-w-5xl"
>
    <div class="space-y-6">
        <div>
            <a
                href="{{ $enrollment ? route('classes.mine') : route('classes.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-heading hover:underline"
            >
                <span aria-hidden="true">&larr;</span>
                <span>{{ $enrollment ? 'Kembali ke Kelas Saya' : 'Kembali ke Kelas Offline' }}</span>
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
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-heading tabular-nums">
                            Sisa {{ $remainingSeats }} / {{ $offlineClass->quota }} kursi
                        </span>
                        <span class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-0.5 text-xs text-slate-muted tabular-nums">
                            {{ $offlineClass->starts_at->translatedFormat('d M Y') }} s/d {{ $offlineClass->ends_at->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">{{ $offlineClass->name }}</h1>

                    <div class="space-y-1 text-sm text-slate-body">
                        <p><strong class="text-heading">Lokasi:</strong> {{ $offlineClass->location }}</p>
                        <p><strong class="text-heading">Jadwal:</strong> {{ $offlineClass->schedule }}</p>
                    </div>

                    @if ($offlineClass->description)
                        <p class="max-w-2xl whitespace-pre-line pt-1 text-sm leading-relaxed text-slate-body">
                            {{ $offlineClass->description }}
                        </p>
                    @endif
                </div>

                <div class="flex shrink-0 flex-col items-start gap-2 rounded-xl border border-line bg-mist p-4 md:min-w-64 md:items-end">
                    <p class="font-display text-2xl font-bold tabular-nums text-heading">{{ $offlineClass->formattedPrice() }}</p>

                    @if ($hasActiveAccess)
                        <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-1 text-xs font-semibold text-status-success-fg">
                            Terdaftar &middot; Akses aktif s/d {{ $enrollment->ends_at->translatedFormat('d M Y') }}
                        </span>
                    @elseif ($enrollment !== null)
                        <span class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-semibold text-slate-muted">
                            Masa akses kelas berakhir
                        </span>
                    @elseif ($offlineClass->hasEnded())
                        <span class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-semibold text-slate-muted">
                            Kelas sudah berakhir
                        </span>
                    @elseif ($remainingSeats <= 0)
                        <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-1 text-xs font-semibold text-status-error-fg">
                            Kuota Penuh
                        </span>
                    @elseif ($offlineClass->isFree())
                        <form method="POST" action="{{ route('classes.checkout', $offlineClass) }}" class="w-full" data-loading-form>
                            @csrf
                            <x-auth.button loading-text="Mendaftar...">Daftar Gratis</x-auth.button>
                        </form>
                    @else
                        <button
                            type="button"
                            data-modal-open="modal-checkout-class"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                        >
                            Daftar & Bayar Kelas
                        </button>
                    @endif
                </div>
            </div>

            @if ($hasActiveAccess && filled($offlineClass->group_url))
                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface p-4">
                    <p class="text-sm font-semibold text-navy-ink">
                        Bergabung ke grup diskusi peserta kelas ini
                    </p>
                    <a
                        href="{{ $offlineClass->group_url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-10 items-center justify-center rounded-full bg-navy px-5 py-2 text-xs font-semibold text-white hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy"
                    >
                        Join Grup
                    </a>
                </div>
            @endif
        </section>

        {{-- Paket Try Out yang Termasuk --}}
        @if ($offlineClass->packages->isNotEmpty())
            <section class="rounded-2xl border border-line bg-card p-5 shadow-sm sm:p-6">
                <h2 class="font-display text-lg font-bold text-heading">Paket Try Out Termasuk ({{ $offlineClass->packages->count() }})</h2>
                <p class="mt-0.5 text-xs text-slate-muted">
                    Akses paket try out otomatis terbuka hingga tanggal selesai kelas.
                </p>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($offlineClass->packages as $pkg)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface p-4">
                            <div>
                                <p class="text-sm font-bold text-heading">{{ $pkg->name }}</p>
                                <p class="text-xs text-slate-muted">{{ $pkg->typeLabel() }}</p>
                            </div>
                            @if ($hasActiveAccess)
                                <a
                                    href="{{ route('packages.show', $pkg) }}"
                                    class="inline-flex min-h-9 shrink-0 items-center rounded-lg bg-navy px-3 py-1.5 text-xs font-semibold text-white dark:bg-yellow dark:text-navy"
                                >
                                    Buka Paket
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Video Pembelajaran Kelas (hanya tampil jika peserta punya akses aktif) --}}
        @if ($hasActiveAccess && $accessibleVideos->isNotEmpty())
            <x-video-list
                :videos="$accessibleVideos"
                :progress-map="$videoProgressMap"
                source="kelas"
                :ref-slug="$offlineClass->slug"
                title="Video Pembelajaran Kelas"
            />
        @endif
    </div>

    {{-- Modal Checkout Kelas Offline + Kode Promo --}}
    @if ($enrollment === null && ! $offlineClass->isFree() && $offlineClass->isPublished() && ! $offlineClass->hasEnded() && $remainingSeats > 0)
        <dialog
            id="modal-checkout-class"
            class="m-auto w-[min(92vw,30rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-2xl backdrop:bg-navy-dark/65"
        >
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <div>
                    <h2 class="font-display text-lg font-bold text-heading">Daftar Kelas Offline</h2>
                    <p class="text-xs text-slate-muted">{{ $offlineClass->name }}</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist">
                    &times;
                </button>
            </div>

            <form method="POST" action="{{ route('classes.checkout', $offlineClass) }}" class="space-y-4 p-5" data-loading-form>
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
                                onclick="document.getElementById('class-bank-code').value='{{ $bank['bank_code'] }}'"
                                class="h-4 w-4 text-navy focus:ring-gold"
                            >
                            <div>
                                <p class="text-sm font-bold text-heading">{{ $bank['name'] }}</p>
                                <p class="text-xs text-slate-muted">Virtual Account {{ $bank['bank_code'] }}</p>
                            </div>
                        </label>
                    @endforeach
                    <input type="hidden" name="bank_code" id="class-bank-code" value="">
                </div>

                <div class="space-y-1.5">
                    <label for="class-promo-code" class="block text-xs font-semibold text-heading">Kode Promo / Voucher (opsional)</label>
                    <div class="flex gap-2">
                        <input
                            id="class-promo-code"
                            type="text"
                            name="promo_code"
                            value="{{ old('promo_code') }}"
                            placeholder="Masukkan kode voucher..."
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm uppercase text-navy-ink"
                        >
                        <button
                            type="button"
                            id="btn-check-class-promo"
                            data-url="{{ route('classes.promo.check', $offlineClass) }}"
                            class="inline-flex min-h-10 shrink-0 items-center rounded-lg border border-line bg-mist px-3.5 text-xs font-semibold text-heading hover:bg-ice"
                        >
                            Cek
                        </button>
                    </div>
                    <p id="class-promo-feedback" class="text-xs text-slate-muted"></p>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-line bg-mist px-4 py-3 text-sm">
                    <span class="font-semibold text-heading">Total Bayar</span>
                    <span id="class-final-price" class="font-display text-lg font-bold tabular-nums text-heading">{{ $offlineClass->formattedPrice() }}</span>
                </div>

                <x-auth.button loading-text="Memproses...">Lanjutkan Pembayaran</x-auth.button>
            </form>
        </dialog>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const btn = document.getElementById('btn-check-class-promo');
                const input = document.getElementById('class-promo-code');
                const feedback = document.getElementById('class-promo-feedback');
                const priceEl = document.getElementById('class-final-price');
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                if (!btn || !input) return;

                btn.addEventListener('click', async () => {
                    const code = input.value.trim();
                    if (!code) return;
                    feedback.textContent = 'Memeriksa kode voucher...';
                    try {
                        const res = await fetch(btn.getAttribute('data-url'), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: JSON.stringify({ promo_code: code }),
                        });
                        const data = await res.json();
                        if (res.ok && data.valid) {
                            feedback.textContent = `${data.message} (${data.formatted_discount})`;
                            if (priceEl) priceEl.textContent = data.formatted_final_amount;
                        } else {
                            feedback.textContent = data.message || 'Kode promo tidak valid.';
                        }
                    } catch {
                        feedback.textContent = 'Gagal memeriksa kode promo.';
                    }
                });
            });
        </script>
    @endif
</x-user.layout>
