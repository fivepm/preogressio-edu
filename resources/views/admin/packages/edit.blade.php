<x-auth.layout
    title="Ubah Paket Try Out"
    description="Perbarui detail, harga, masa aktif, atau status paket try out."
    max-width="max-w-3xl"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.packages.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Daftar Paket
        </a>
    </x-slot:headerActions>

    <div class="space-y-6">
        <x-admin.nav active="packages" />

        <x-auth.card
            title="Ubah Paket: {{ $package->name }}"
            subtitle="Perubahan harga tidak memengaruhi order yang sudah dibuat sebelumnya."
        >
            <form method="POST" action="{{ route('admin.packages.update', $package) }}" data-loading-form class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.input
                        name="name"
                        label="Nama paket"
                        :value="old('name', $package->name)"
                        required
                    />

                    <x-auth.input
                        name="slug"
                        label="Slug URL"
                        :value="old('slug', $package->slug)"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.select name="type" label="Jenis ujian" required>
                        <option value="cpns" @selected(old('type', $package->type) === 'cpns')>CPNS</option>
                        <option value="kedinasan" @selected(old('type', $package->type) === 'kedinasan')>Sekolah Kedinasan</option>
                    </x-auth.select>

                    <x-auth.select name="status" label="Status" required>
                        <option value="draft" @selected(old('status', $package->status) === 'draft')>Draft</option>
                        <option value="published" @selected(old('status', $package->status) === 'published')>Terbit</option>
                    </x-auth.select>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.input
                        name="price"
                        label="Harga (Rupiah)"
                        type="number"
                        min="0"
                        step="1"
                        :value="old('price', $package->price)"
                        hint="Isi 0 untuk paket gratis."
                        required
                    />

                    <x-auth.input
                        name="access_days"
                        label="Masa aktif (hari)"
                        type="number"
                        min="1"
                        step="1"
                        :value="old('access_days', $package->access_days)"
                        placeholder="Selamanya"
                        hint="Kosongkan untuk akses selamanya."
                    />
                </div>

                <div class="space-y-1.5">
                    <label for="description" class="block text-sm font-semibold text-navy-ink">
                        Deskripsi singkat
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >{{ old('description', $package->description) }}</textarea>
                    @error('description')
                        <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <x-auth.button :full-width="false" loading-text="Menyimpan perubahan...">
                        Simpan Perubahan
                    </x-auth.button>

                    <a
                        href="{{ route('admin.packages.index') }}"
                        class="inline-flex min-h-11 items-center rounded-lg border border-line px-5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </x-auth.card>
    </div>
</x-auth.layout>
