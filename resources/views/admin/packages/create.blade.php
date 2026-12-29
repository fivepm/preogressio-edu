<x-admin.layout
    title="Tambah Paket Try Out"
    subtitle="Paket baru dibuat sebagai Draft terlebih dahulu agar Anda dapat menyusun 110 soal sebelum diterbitkan."
    description="Buat paket try out SKD baru."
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

    <div class="max-w-4xl">
        <x-auth.card
            title="Informasi Paket Baru"
            subtitle="Isi detail paket, jenis ujian, harga, ambang batas, dan petunjuk ujian."
        >
            <form method="POST" action="{{ route('admin.packages.store') }}" enctype="multipart/form-data" data-loading-form class="space-y-4">
                @csrf
                <input type="hidden" name="status" value="draft">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.input
                        name="name"
                        label="Nama paket"
                        placeholder="Contoh: Try Out SKD CPNS Batch 1"
                        required
                    />

                    <x-auth.input
                        name="slug"
                        label="Slug URL (opsional)"
                        placeholder="Kosongkan untuk dibuat otomatis"
                        hint="Huruf kecil, angka, dan tanda hubung."
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-auth.select name="type" label="Jenis ujian" required>
                        <option value="cpns" @selected(old('type', 'cpns') === 'cpns')>CPNS (Default 65/80/166)</option>
                        <option value="kedinasan" @selected(old('type') === 'kedinasan')>Sekolah Kedinasan (Default 65/80/156)</option>
                    </x-auth.select>

                    <x-auth.input
                        name="price"
                        label="Harga asli (Rupiah)"
                        type="number"
                        min="0"
                        step="1"
                        value="0"
                        hint="Isi 0 untuk paket gratis."
                        required
                    />

                    <x-auth.input
                        name="discount_amount"
                        label="Potongan harga (Rupiah)"
                        type="number"
                        min="0"
                        step="1"
                        value="0"
                        hint="Nominal potongan langsung (bukan %)."
                    />

                    <x-auth.input
                        name="access_days"
                        label="Masa aktif (hari)"
                        type="number"
                        min="1"
                        step="1"
                        placeholder="Selamanya"
                        hint="Kosongkan untuk selamanya."
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-auth.input
                        name="passing_twk"
                        label="Ambang batas TWK (opsional)"
                        type="number"
                        min="0"
                        max="150"
                        placeholder="Default: 65"
                    />
                    <x-auth.input
                        name="passing_tiu"
                        label="Ambang batas TIU (opsional)"
                        type="number"
                        min="0"
                        max="175"
                        placeholder="Default: 80"
                    />
                    <x-auth.input
                        name="passing_tkp"
                        label="Ambang batas TKP (opsional)"
                        type="number"
                        min="0"
                        max="225"
                        placeholder="CPNS 166 / Kedinasan 156"
                    />
                </div>

                <div class="space-y-1.5">
                    <label for="thumbnail" class="block text-sm font-semibold text-navy-ink">
                        Thumbnail foto paket (opsional)
                    </label>
                    <input
                        id="thumbnail"
                        name="thumbnail"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full rounded-lg border border-line bg-surface p-2 text-sm text-slate-body file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                    >
                    <p class="text-xs text-slate-muted">
                        Rasio 16:9 disarankan (contoh: 1280x720 px). Format JPG, PNG, atau WebP, maksimal 2 MB.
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
                        rows="3"
                        placeholder="Jelaskan isi paket, jumlah try out, atau sasaran peserta."
                        class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >{{ old('description') }}</textarea>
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
                        rows="3"
                        placeholder="Tuliskan arahan sebelum peserta memulai try out (jika kosong, petunjuk standar SKD ditampilkan)."
                        class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >{{ old('instructions') }}</textarea>
                    @error('instructions')
                        <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                    @enderror
                </div>

                <x-auth.input
                    name="group_url"
                    label="Tautan Join Grup WhatsApp/Telegram (opsional)"
                    type="url"
                    placeholder="https://chat.whatsapp.com/..."
                    hint="Hanya tampil bagi peserta yang memiliki akses aktif."
                />

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <x-auth.button :full-width="false" loading-text="Menyimpan paket...">
                        Simpan Paket Draft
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
