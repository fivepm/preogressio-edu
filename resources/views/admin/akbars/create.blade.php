<x-admin.layout
    title="Tambah Try Out Akbar"
    subtitle="Tentukan paket soal eksklusif, jadwal buka & selesai (WIB), harga, dan status."
    description="Form tambah Try Out Akbar."
    active="akbars"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.akbars.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali
        </a>
    </x-slot:headerActions>

    <x-auth.card title="Informasi Try Out Akbar">
        <form method="POST" action="{{ route('admin.akbars.store') }}" class="space-y-5" data-loading-form>
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="name"
                    label="Nama Try Out Akbar"
                    placeholder="Contoh: Try Out Akbar SKD Nasional #1"
                    :value="old('name')"
                    required
                />

                <x-auth.input
                    name="slug"
                    label="Slug URL (opsional)"
                    placeholder="Otomatis dari nama jika dikosongkan"
                    :value="old('slug')"
                />
            </div>

            <div class="space-y-1.5">
                <label for="description" class="block text-sm font-semibold text-heading">Deskripsi</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-gold focus:outline-none"
                    placeholder="Informasi singkat tentang pelaksanaan Try Out Akbar."
                >{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                @enderror
            </div>

            <x-auth.select name="package_id" label="Paket Soal Khusus Akbar (110 soal)" required>
                <option value="">Pilih paket soal eksklusif</option>
                @foreach ($packages as $pkg)
                    <option value="{{ $pkg->id }}" @selected((string) old('package_id') === (string) $pkg->id)>
                        {{ $pkg->name }} ({{ strtoupper($pkg->type) }} · {{ $pkg->status === 'published' ? 'Terbit' : 'Draft' }})
                    </option>
                @endforeach
            </x-auth.select>
            <p class="text-xs text-slate-muted">
                Paket yang dipilih akan ditandai khusus Try Out Akbar dan soal di dalamnya tidak boleh dipakai di paket lain.
            </p>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="starts_at"
                    type="datetime-local"
                    label="Jadwal Buka Ujian (WIB)"
                    :value="old('starts_at')"
                    required
                />

                <x-auth.input
                    name="ends_at"
                    type="datetime-local"
                    label="Jadwal Selesai Ujian (WIB)"
                    :value="old('ends_at')"
                    required
                />
            </div>
            <p class="text-xs text-slate-muted">
                Pendaftaran otomatis ditutup 105 menit sebelum jadwal selesai. Pembahasan, KEY MASTER, dan report terbuka setelah jadwal selesai.
            </p>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-auth.input
                    name="price"
                    type="number"
                    min="0"
                    label="Harga Pendaftaran (Rp)"
                    :value="old('price', 0)"
                    required
                />

                <x-auth.input
                    name="discount_amount"
                    type="number"
                    min="0"
                    label="Potongan Harga (Rp)"
                    :value="old('discount_amount', 0)"
                />

                <x-auth.select name="status" label="Status" required>
                    <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
                    <option value="published" @selected(old('status') === 'published')>Terbit</option>
                </x-auth.select>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-auth.button :full-width="false" loading-text="Menyimpan...">
                    Simpan Try Out Akbar
                </x-auth.button>
                <a
                    href="{{ route('admin.akbars.index') }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Batal
                </a>
            </div>
        </form>
    </x-auth.card>
</x-admin.layout>
