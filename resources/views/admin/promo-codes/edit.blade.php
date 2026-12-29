@php
    $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
@endphp

<x-admin.layout
    title="Ubah Kode Promo: {{ $promoCode->code }}"
    subtitle="Perbarui pengaturan potongan, peruntukan, batas pemakaian, atau masa berlaku kode promo."
    description="Ubah kode promo."
    active="promo-codes"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.promo-codes.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Kode Promo
        </a>
    </x-slot:headerActions>

    <div class="max-w-4xl">
        <x-auth.card title="Edit Kode Promo">
            <form method="POST" action="{{ route('admin.promo-codes.update', $promoCode) }}" data-loading-form class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.input
                        name="code"
                        label="Kode promo"
                        :value="old('code', $promoCode->code)"
                        required
                    />
                    <x-auth.input
                        name="name"
                        label="Nama promo"
                        :value="old('name', $promoCode->name)"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.select name="target_scope" label="Peruntukan promo" required>
                        @foreach ($scopes as $scopeKey => $scopeLabel)
                            <option value="{{ $scopeKey }}" @selected(old('target_scope', $promoCode->target_scope) === $scopeKey)>
                                {{ $scopeLabel }}
                            </option>
                        @endforeach
                    </x-auth.select>

                    <x-auth.select name="target_package_id" label="Khusus paket tertentu (opsional)">
                        <option value="">Semua paket try out</option>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}" @selected((string) old('target_package_id', $promoCode->target_package_id) === (string) $pkg->id)>
                                {{ $pkg->name }}
                            </option>
                        @endforeach
                    </x-auth.select>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-auth.select name="discount_type" label="Jenis potongan" required>
                        <option value="nominal" @selected(old('discount_type', $promoCode->discount_type) === 'nominal')>Nominal (Rp)</option>
                        <option value="percent" @selected(old('discount_type', $promoCode->discount_type) === 'percent')>Persentase (%)</option>
                    </x-auth.select>

                    <x-auth.input
                        name="discount_value"
                        label="Nilai potongan"
                        type="number"
                        min="1"
                        step="1"
                        :value="old('discount_value', $promoCode->discount_value)"
                        required
                    />

                    <x-auth.input
                        name="max_discount"
                        label="Maks. potongan (khusus %)"
                        type="number"
                        min="1"
                        step="1"
                        :value="old('max_discount', $promoCode->max_discount)"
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
                        :value="old('min_purchase', $promoCode->min_purchase)"
                    />
                    <x-auth.input
                        name="usage_limit"
                        label="Kuota total (opsional)"
                        type="number"
                        min="1"
                        step="1"
                        :value="old('usage_limit', $promoCode->usage_limit)"
                        placeholder="Tanpa batas"
                    />
                    <x-auth.input
                        name="per_user_limit"
                        label="Batas per peserta"
                        type="number"
                        min="1"
                        step="1"
                        :value="old('per_user_limit', $promoCode->per_user_limit)"
                        placeholder="Tanpa batas"
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.input
                        name="starts_at"
                        label="Mulai berlaku (WIB, opsional)"
                        type="datetime-local"
                        :value="old('starts_at', $promoCode->starts_at?->copy()->timezone($displayTz)->format('Y-m-d\TH:i'))"
                    />
                    <x-auth.input
                        name="ends_at"
                        label="Berakhir pada (WIB, opsional)"
                        type="datetime-local"
                        :value="old('ends_at', $promoCode->ends_at?->copy()->timezone($displayTz)->format('Y-m-d\TH:i'))"
                    />
                </div>

                <x-auth.select name="is_active" label="Status">
                    <option value="1" @selected((string) old('is_active', $promoCode->is_active ? '1' : '0') === '1')>Aktif</option>
                    <option value="0" @selected((string) old('is_active', $promoCode->is_active ? '1' : '0') === '0')>Nonaktif</option>
                </x-auth.select>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <x-auth.button :full-width="false" loading-text="Menyimpan...">
                        Simpan Perubahan
                    </x-auth.button>
                    <a
                        href="{{ route('admin.promo-codes.index') }}"
                        class="inline-flex min-h-11 items-center rounded-lg border border-line px-5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </x-auth.card>
    </div>
</x-admin.layout>
