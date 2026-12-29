<x-auth.layout
    title="{{ $package->name }}"
    description="Detail paket dan pemilihan metode pembayaran."
    max-width="max-w-3xl"
>
    <x-slot:headerActions>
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

            <div class="rounded-xl border border-line bg-mist p-4">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-sm text-slate-muted">Harga Paket</span>
                    <span class="font-display text-2xl font-bold text-heading tabular-nums">
                        {{ $package->formattedPrice() }}
                    </span>
                </div>
                @if (! $package->isFree())
                    <p class="mt-2 text-xs text-slate-muted">
                        Biaya admin metode pembayaran ditambahkan pada total tagihan sesuai ketentuan Paycraft.
                    </p>
                @endif
            </div>

            @if ($activeEntitlement !== null)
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
                                                Semua e-wallet & m-banking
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
