@php
    $checkedIds = old('package_ids', $selectedPackageIds);
@endphp

<x-admin.layout
    title="Ubah Paket Belajar"
    subtitle="Perbarui informasi, harga, masa aktif, dan daftar paket try out."
    description="Form ubah Paket Belajar (Bundling)."
    active="bundles"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.bundles.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali
        </a>
    </x-slot:headerActions>

    <x-auth.card title="Ubah {{ $bundle->name }}">
        <form method="POST" action="{{ route('admin.bundles.update', $bundle) }}" class="space-y-5" data-loading-form>
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="name"
                    label="Nama Paket Belajar"
                    :value="old('name', $bundle->name)"
                    required
                />

                <x-auth.input
                    name="slug"
                    label="Slug URL"
                    :value="old('slug', $bundle->slug)"
                    required
                />
            </div>

            <div class="space-y-1.5">
                <label for="description" class="block text-sm font-semibold text-heading">Deskripsi</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-gold focus:outline-none"
                >{{ old('description', $bundle->description) }}</textarea>
                @error('description')
                    <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                @enderror
            </div>

            <x-auth.input
                name="group_url"
                type="url"
                label="Tautan Grup Diskusi (opsional, khusus https://)"
                placeholder="https://chat.whatsapp.com/... atau https://t.me/..."
                :value="old('group_url', $bundle->group_url)"
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <x-auth.input
                    name="price"
                    type="number"
                    min="0"
                    label="Harga Bundling (Rp)"
                    :value="old('price', $bundle->price)"
                    required
                />

                <x-auth.input
                    name="discount_amount"
                    type="number"
                    min="0"
                    label="Potongan Harga (Rp)"
                    :value="old('discount_amount', $bundle->discount_amount)"
                />

                <x-auth.input
                    name="access_days"
                    type="number"
                    min="1"
                    label="Masa Aktif (hari)"
                    placeholder="Kosong = selamanya"
                    :value="old('access_days', $bundle->access_days)"
                />

                <x-auth.select name="status" label="Status" required>
                    <option value="draft" @selected(old('status', $bundle->status) === 'draft')>Draft</option>
                    <option value="published" @selected(old('status', $bundle->status) === 'published')>Terbit</option>
                </x-auth.select>
            </div>

            <label class="flex items-center gap-2.5 text-sm font-medium text-navy-ink">
                <input
                    type="checkbox"
                    name="is_open_for_sale"
                    value="1"
                    @checked((bool) old('is_open_for_sale', $bundle->is_open_for_sale))
                    class="h-4 w-4 rounded border-line text-navy focus:ring-gold"
                >
                <span>Buka untuk pembelian baru (berlaku jika status Terbit)</span>
            </label>

            <div class="space-y-2">
                <p class="text-sm font-semibold text-heading">Pilih Paket Try Out (minimal 2 paket reguler)</p>
                @error('package_ids')
                    <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                @enderror

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    @foreach ($packages as $pkg)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-mist p-3 text-sm transition-colors hover:bg-ice">
                            <input
                                type="checkbox"
                                name="package_ids[]"
                                value="{{ $pkg->id }}"
                                @checked(in_array($pkg->id, $checkedIds, false))
                                class="mt-1 h-4 w-4 rounded border-line text-navy focus:ring-gold"
                            >
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-heading">{{ $pkg->name }}</span>
                                <span class="mt-0.5 block text-xs text-slate-muted">
                                    {{ strtoupper($pkg->type) }} · {{ $pkg->status === 'published' ? 'Terbit' : 'Draft' }} · {{ $pkg->formattedPrice() }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-auth.button :full-width="false" loading-text="Menyimpan...">
                    Simpan Perubahan
                </x-auth.button>
                <a
                    href="{{ route('admin.bundles.index') }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Batal
                </a>
            </div>
        </form>
    </x-auth.card>
</x-admin.layout>
