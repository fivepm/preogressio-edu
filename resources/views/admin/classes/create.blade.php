<x-admin.layout
    title="Tambah Kelas Offline"
    subtitle="Isi informasi kelas tatap muka beserta paket try out dan video pembelajaran yang termasuk."
    active="classes"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.classes.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading hover:bg-mist"
        >
            Kembali
        </a>
    </x-slot:headerActions>

    <x-auth.card title="Data Kelas Offline">
        <form method="POST" action="{{ route('admin.classes.store') }}" class="space-y-5" data-loading-form>
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input name="name" label="Nama Kelas" placeholder="Contoh: Kelas Intensif SKD Batch 1" :value="old('name')" required />
                <x-auth.input name="slug" label="Slug URL (opsional)" placeholder="Otomatis jika dikosongkan" :value="old('slug')" />
                <x-auth.input name="location" label="Lokasi" placeholder="Alamat lengkap tempat kelas" :value="old('location')" required />
                <x-auth.input name="schedule" label="Jadwal" placeholder="Contoh: Senin-Jumat, 16.00-18.00 WIB" :value="old('schedule')" required />
            </div>

            <div class="space-y-1.5">
                <label for="description" class="block text-sm font-semibold text-heading">Deskripsi (opsional)</label>
                <textarea id="description" name="description" rows="3" class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-gold focus:outline-none">{{ old('description') }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <x-auth.input name="quota" type="number" min="1" label="Kuota Kursi" :value="old('quota', 25)" required />
                <x-auth.input name="price" type="number" min="0" label="Harga (Rp)" :value="old('price', 0)" required />
                <x-auth.input name="starts_at" type="datetime-local" label="Tanggal Mulai" :value="old('starts_at')" required />
                <x-auth.input name="ends_at" type="datetime-local" label="Tanggal Selesai" :value="old('ends_at')" required />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input name="group_url" type="url" label="Tautan Grup Diskusi (opsional, https://)" placeholder="https://chat.whatsapp.com/..." :value="old('group_url')" />
                <x-auth.select name="status" label="Status" required>
                    <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
                    <option value="published" @selected(old('status') === 'published')>Terbit</option>
                </x-auth.select>
            </div>

            <div class="grid grid-cols-1 gap-4 border-t border-line pt-4 sm:grid-cols-2">
                <div>
                    <p class="text-sm font-semibold text-heading">Paket Try Out Termasuk</p>
                    <div class="mt-2 max-h-52 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-mist p-3">
                        @forelse ($packages as $pkg)
                            <label class="flex items-start gap-2 text-xs text-navy-ink">
                                <input type="checkbox" name="package_ids[]" value="{{ $pkg->id }}" @checked(in_array($pkg->id, old('package_ids', []))) class="mt-0.5 rounded border-line">
                                <span>{{ $pkg->name }} ({{ strtoupper($pkg->type) }})</span>
                            </label>
                        @empty
                            <p class="text-xs text-slate-muted">Belum ada paket try out.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <p class="text-sm font-semibold text-heading">Video Pembelajaran Termasuk</p>
                    <div class="mt-2 max-h-52 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-mist p-3">
                        @forelse ($videos as $vid)
                            <label class="flex items-start gap-2 text-xs text-navy-ink">
                                <input type="checkbox" name="video_ids[]" value="{{ $vid->id }}" @checked(in_array($vid->id, old('video_ids', []))) class="mt-0.5 rounded border-line">
                                <span>{{ strtoupper($vid->subtest) }} - {{ $vid->title }}</span>
                            </label>
                        @empty
                            <p class="text-xs text-slate-muted">Belum ada video pembelajaran.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-auth.button :full-width="false" loading-text="Menyimpan...">Simpan Kelas Offline</x-auth.button>
                <a href="{{ route('admin.classes.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 text-sm font-semibold text-heading hover:bg-mist">Batal</a>
            </div>
        </form>
    </x-auth.card>
</x-admin.layout>
