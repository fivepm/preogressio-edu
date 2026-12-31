<x-admin.layout
    title="Ubah Paket Try Out"
    subtitle="Perbarui detail, ambang batas, harga, masa aktif, atau status paket try out."
    description="Perbarui detail, ambang batas, harga, masa aktif, atau status paket try out."
    active="packages"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.packages.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Daftar Paket
        </a>
    </x-slot:headerActions>

    <div class="max-w-4xl space-y-6">
        @if ($errors->any())
            <x-auth.alert type="error">
                <ul class="list-disc space-y-1 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-auth.alert>
        @endif

        <x-auth.card
            title="Ubah Paket: {{ $package->name }}"
            subtitle="Perubahan harga tidak memengaruhi order yang sudah dibuat. Status Terbit mensyaratkan 30 TWK, 35 TIU, dan 45 TKP berstatus Siap Dipakai."
        >
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-mist p-3.5 text-xs">
                <div class="tabular-nums text-navy-ink">
                    Komposisi saat ini:
                    <strong>TWK {{ $summary['counts']['twk'] }}/30</strong>,
                    <strong>TIU {{ $summary['counts']['tiu'] }}/35</strong>,
                    <strong>TKP {{ $summary['counts']['tkp'] }}/45</strong>
                    (Total {{ $summary['counts']['total'] }}/110)
                </div>
                <a
                    href="{{ route('admin.packages.questions.edit', $package) }}"
                    class="font-semibold text-heading underline underline-offset-2"
                >
                    Buka halaman Susun Soal
                </a>
            </div>

            <form method="POST" action="{{ route('admin.packages.update', $package) }}" enctype="multipart/form-data" data-loading-form class="space-y-4">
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

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-auth.select name="type" label="Jenis ujian" required>
                        <option value="cpns" @selected(old('type', $package->type) === 'cpns')>CPNS</option>
                        <option value="kedinasan" @selected(old('type', $package->type) === 'kedinasan')>Sekolah Kedinasan</option>
                    </x-auth.select>

                    <x-auth.select name="status" label="Status" required>
                        <option value="draft" @selected(old('status', $package->status) === 'draft')>Draft</option>
                        <option value="published" @selected(old('status', $package->status) === 'published')>Terbit</option>
                    </x-auth.select>

                    <x-auth.select name="is_open_for_sale" label="Akses Pembelian Baru" required>
                        <option value="1" @selected((string) old('is_open_for_sale', ($package->is_open_for_sale ?? true) ? '1' : '0') === '1')>Dibuka di Katalog</option>
                        <option value="0" @selected((string) old('is_open_for_sale', ($package->is_open_for_sale ?? true) ? '1' : '0') === '0')>Ditutup (hanya pembeli lama)</option>
                    </x-auth.select>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-auth.input
                        name="passing_twk"
                        label="Ambang batas TWK"
                        type="number"
                        min="0"
                        max="150"
                        :value="old('passing_twk', $package->passing_twk)"
                        required
                    />
                    <x-auth.input
                        name="passing_tiu"
                        label="Ambang batas TIU"
                        type="number"
                        min="0"
                        max="175"
                        :value="old('passing_tiu', $package->passing_tiu)"
                        required
                    />
                    <x-auth.input
                        name="passing_tkp"
                        label="Ambang batas TKP"
                        type="number"
                        min="0"
                        max="225"
                        :value="old('passing_tkp', $package->passing_tkp)"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-auth.input
                        name="price"
                        label="Harga asli (Rupiah)"
                        type="number"
                        min="0"
                        step="1"
                        :value="old('price', $package->price)"
                        hint="Isi 0 untuk paket gratis."
                        required
                    />

                    <x-auth.input
                        name="discount_amount"
                        label="Potongan harga (Rupiah)"
                        type="number"
                        min="0"
                        step="1"
                        :value="old('discount_amount', $package->discount_amount ?? 0)"
                        hint="Nominal potongan langsung (bukan %)."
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

                <div class="space-y-2">
                    <label for="thumbnail" class="block text-sm font-semibold text-navy-ink">
                        Thumbnail foto paket (opsional)
                    </label>
                    @if ($package->thumbnailUrl())
                        <div class="flex flex-col gap-3 rounded-xl border border-line bg-mist p-3 sm:flex-row sm:items-center">
                            <img
                                src="{{ $package->thumbnailUrl() }}"
                                alt="Thumbnail {{ $package->name }}"
                                class="aspect-video w-44 rounded-lg border border-line object-cover"
                            >
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-status-error-fg">
                                <input type="checkbox" name="remove_thumbnail" value="1" class="h-4 w-4 rounded border-line">
                                <span>Hapus thumbnail saat ini</span>
                            </label>
                        </div>
                    @endif
                    <input
                        id="thumbnail"
                        name="thumbnail"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full rounded-lg border border-line bg-surface p-2 text-sm text-slate-body file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                    >
                    <p class="text-xs text-slate-muted">
                        Rasio 16:9 disarankan. Format JPG, PNG, atau WebP, maksimal 2 MB. Unggah gambar baru untuk mengganti thumbnail.
                    </p>
                    @error('thumbnail')
                        <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                    @enderror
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

                <div class="space-y-1.5">
                    <label for="instructions" class="block text-sm font-semibold text-navy-ink">
                        Petunjuk persiapan ujian (opsional)
                    </label>
                    <textarea
                        id="instructions"
                        name="instructions"
                        rows="4"
                        placeholder="Tuliskan arahan sebelum peserta memulai try out (jika kosong, petunjuk standar SKD ditampilkan)."
                        class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >{{ old('instructions', $package->instructions) }}</textarea>
                    @error('instructions')
                        <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                    @enderror
                </div>

                <x-auth.input
                    name="group_url"
                    label="Tautan Join Grup WhatsApp/Telegram (opsional)"
                    type="url"
                    :value="old('group_url', $package->group_url)"
                    placeholder="https://chat.whatsapp.com/..."
                    hint="Hanya tampil bagi peserta yang memiliki akses aktif."
                />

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
</x-admin.layout>
