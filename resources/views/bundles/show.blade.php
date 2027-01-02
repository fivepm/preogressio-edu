<x-user.layout
    title="{{ $bundle->name }}"
    description="{{ $bundle->description ?: 'Detail Paket Belajar dan progres tiap try out.' }}"
    active="bundles"
    max-width="max-w-5xl"
>
    @php
        $percentDone = $totalPackages > 0 ? (int) round(($completedCount / $totalPackages) * 100) : 0;
        $hasPayableMethods = ($paymentMethods['qris'] !== null) || ! empty($paymentMethods['va']);
    @endphp

    <div class="space-y-6">
        <div>
            <a
                href="{{ route('bundles.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-heading hover:underline"
            >
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Paket Belajar</span>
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

        <section class="overflow-hidden rounded-2xl border border-line bg-card p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-5 md:flex-row md:items-start md:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-heading tabular-nums">
                            Paket Belajar · {{ $totalPackages }} Try Out
                        </span>
                        <span class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-0.5 text-xs font-medium text-slate-muted">
                            Masa aktif: {{ $bundle->accessLabel() }}
                        </span>
                    </div>

                    <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                        {{ $bundle->name }}
                    </h1>

                    @if ($bundle->description)
                        <p class="max-w-2xl text-sm leading-relaxed text-slate-body">
                            {{ $bundle->description }}
                        </p>
                    @endif
                </div>

                <div class="flex shrink-0 flex-col items-start gap-2 rounded-xl border border-line bg-mist p-4 md:min-w-60 md:items-end">
                    @if ($bundle->hasDiscount())
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-muted line-through tabular-nums">{{ $bundle->formattedOriginalPrice() }}</span>
                            <span class="rounded bg-status-error-bg px-2 py-0.5 text-xs font-bold text-status-error-fg tabular-nums">-{{ $bundle->discountPercentage() }}%</span>
                        </div>
                    @endif
                    <p class="font-display text-2xl font-bold text-heading tabular-nums">
                        {{ $bundle->formattedPrice() }}
                    </p>

                    @if ($allOwned)
                        <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-1 text-xs font-semibold text-status-success-fg">
                            Semua Paket Sudah Aktif
                        </span>
                    @elseif ($bundle->isOpenForSale())
                        @if ($bundle->isFree())
                            <form method="POST" action="{{ route('bundles.checkout', $bundle) }}" class="w-full" data-loading-form>
                                @csrf
                                <x-auth.button loading-text="Mengaktifkan...">
                                    Aktifkan Gratis
                                </x-auth.button>
                            </form>
                        @else
                            <button
                                type="button"
                                data-modal-open="modal-checkout-bundle"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                            >
                                Beli Paket Belajar
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Peringatan jika salah satu paket di dalam bundling sudah dimiliki --}}
            @if ($ownedPackages->isNotEmpty() && ! $allOwned)
                <div class="mt-5 rounded-xl border border-gold bg-cream p-4 text-sm text-navy-ink">
                    <p class="font-semibold text-heading">
                        Perhatian: Kamu sudah memiliki {{ $ownedPackages->count() }} dari {{ $totalPackages }} paket di dalam bundling ini
                    </p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-body">
                        Paket yang sudah kamu miliki: <strong>{{ $ownedPackages->pluck('name')->implode(', ') }}</strong>.
                        Jika kamu tetap membeli paket belajar ini, seluruh paket di dalamnya akan aktif dan masa akses lama yang lebih panjang tidak akan dipersingkat.
                    </p>
                </div>
            @endif

            {{-- Ringkasan Progres Try Out --}}
            <div class="mt-5 rounded-xl border border-line bg-mist p-4">
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="font-semibold text-heading">Progres Try Out dalam Paket Belajar</span>
                    <span class="font-semibold text-navy-ink tabular-nums">{{ $completedCount }} / {{ $totalPackages }} selesai ({{ $percentDone }}%)</span>
                </div>
                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-surface">
                    <div
                        class="h-full rounded-full bg-navy transition-all dark:bg-yellow"
                        style="width: {{ $percentDone }}%"
                    ></div>
                </div>
            </div>

            @if ($hasBundleEntitlement && filled($bundle->group_url))
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface p-4">
                    <p class="text-sm font-semibold text-navy-ink">
                        Bergabung ke grup diskusi peserta paket belajar ini
                    </p>
                    <a
                        href="{{ $bundle->group_url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-full bg-navy px-5 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                    >
                        Join Grup
                    </a>
                </div>
            @endif
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-lg font-bold text-heading">
                Daftar Paket Try Out di Dalam Bundling
            </h2>

            <div class="space-y-3">
                @foreach ($packageProgress as $index => $item)
                    @php
                        $pkg = $item['package'];
                        $status = $item['status'];
                        $badge = match ($status) {
                            'completed' => ['label' => 'Selesai', 'class' => 'border-status-success-border bg-status-success-bg text-status-success-fg'],
                            'in_progress' => ['label' => 'Sedang Dikerjakan', 'class' => 'border-gold bg-cream text-heading'],
                            'ready' => ['label' => 'Siap Dikerjakan', 'class' => 'border-line bg-ice text-heading'],
                            default => ['label' => 'Belum Dimiliki', 'class' => 'border-line bg-mist text-slate-muted'],
                        };
                    @endphp
                    <div class="flex flex-col gap-3 rounded-2xl border border-line bg-card p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-slate-muted tabular-nums">#{{ $index + 1 }}</span>
                                <h3 class="font-display text-base font-bold text-heading">{{ $pkg->name }}</h3>
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-muted tabular-nums">
                                <span>{{ $pkg->typeLabel() }}</span>
                                @if ($item['first_finished'])
                                    <span>
                                        Skor Pertama:
                                        <strong class="text-navy-ink">{{ $item['first_finished']->score_total }}</strong>
                                        ({{ $item['first_finished']->passed ? 'LULUS' : 'TIDAK LULUS' }})
                                    </span>
                                @endif
                                @if ($item['finished_count'] > 1 && $item['latest_finished'])
                                    <span>
                                        Terbaru (#{{ $item['latest_finished']->number }}):
                                        <strong class="text-navy-ink">{{ $item['latest_finished']->score_total }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($item['entitlement'] !== null)
                                <a
                                    href="{{ route('leaderboard.package', $pkg) }}"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line bg-surface px-3.5 py-2 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                >
                                    Leaderboard
                                </a>
                                <a
                                    href="{{ route('packages.show', $pkg) }}"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    {{ $status === 'in_progress' ? 'Lanjutkan Ujian' : ($status === 'completed' ? 'Buka Paket & Hasil' : 'Mulai Try Out') }}
                                </a>
                            @else
                                <a
                                    href="{{ route('packages.show', $pkg) }}"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                >
                                    Lihat Detail Paket
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        @if (isset($accessibleVideos) && $accessibleVideos->isNotEmpty())
            <x-video-list
                :videos="$accessibleVideos"
                :progress-map="$videoProgressMap"
                source="bundling"
                :ref-slug="$bundle->slug"
                title="Video Pembelajaran Bundling"
            />
        @endif
    </div>

    {{-- Modal Checkout Bundling --}}
    @if (! $allOwned && ! $bundle->isFree() && $bundle->isOpenForSale())
        <dialog
            id="modal-checkout-bundle"
            class="m-auto w-[min(92vw,30rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-2xl backdrop:bg-navy-dark/65"
        >
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <div>
                    <h2 class="font-display text-lg font-bold text-heading">Pilih Metode Pembayaran</h2>
                    <p class="text-xs text-slate-muted">{{ $bundle->name }}</p>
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

            <form method="POST" action="{{ route('bundles.checkout', $bundle) }}" class="space-y-4 p-5" data-loading-form>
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
                                onclick="document.getElementById('bundle-bank-code').value='{{ $bank['bank_code'] }}'"
                                class="h-4 w-4 text-navy focus:ring-gold"
                            >
                            <div>
                                <p class="text-sm font-bold text-heading">{{ $bank['name'] }}</p>
                                <p class="text-xs text-slate-muted">Virtual Account {{ $bank['bank_code'] }}</p>
                            </div>
                        </label>
                    @endforeach
                    <input type="hidden" name="bank_code" id="bundle-bank-code" value="">
                </div>

                <div class="space-y-1.5">
                    <label for="bundle-promo-code" class="block text-xs font-semibold text-heading">Kode Promo / Voucher (opsional)</label>
                    <div class="flex gap-2">
                        <input
                            id="bundle-promo-code"
                            type="text"
                            name="promo_code"
                            placeholder="Masukkan kode promo"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm uppercase text-navy-ink focus:border-gold focus:outline-none"
                        >
                        <button
                            type="button"
                            id="btn-check-bundle-promo"
                            data-check-url="{{ route('bundles.promo.check', $bundle) }}"
                            class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-line px-3.5 text-xs font-semibold text-heading hover:bg-mist"
                        >
                            Pakai
                        </button>
                    </div>
                    <p id="bundle-promo-feedback" class="text-xs text-slate-muted"></p>
                </div>

                <div class="rounded-xl border border-line bg-mist p-3.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-muted">Total Bayar</span>
                        <span id="bundle-final-price" class="font-display text-lg font-bold text-heading tabular-nums">
                            {{ $bundle->formattedPrice() }}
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
                        Beli Paket Belajar
                    </x-auth.button>
                </div>
            </form>
        </dialog>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const btn = document.getElementById('btn-check-bundle-promo');
                if (!btn) return;
                const input = document.getElementById('bundle-promo-code');
                const feedback = document.getElementById('bundle-promo-feedback');
                const finalPrice = document.getElementById('bundle-final-price');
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
