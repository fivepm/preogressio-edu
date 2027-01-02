@php
    $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
    $startsValue = old('starts_at', $akbar->starts_at?->copy()->timezone($displayTz)->format('Y-m-d\TH:i'));
    $endsValue = old('ends_at', $akbar->ends_at?->copy()->timezone($displayTz)->format('Y-m-d\TH:i'));
@endphp

<x-admin.layout
    title="Ubah Try Out Akbar"
    subtitle="Perbarui jadwal, harga, status, dan informasi Try Out Akbar."
    description="Form ubah Try Out Akbar."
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

    <x-auth.card title="Ubah {{ $akbar->name }}">
        <form method="POST" action="{{ route('admin.akbars.update', $akbar) }}" class="space-y-5" data-loading-form>
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="name"
                    label="Nama Try Out Akbar"
                    :value="old('name', $akbar->name)"
                    required
                />

                <x-auth.input
                    name="slug"
                    label="Slug URL"
                    :value="old('slug', $akbar->slug)"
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
                >{{ old('description', $akbar->description) }}</textarea>
                @error('description')
                    <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                @enderror
            </div>

            <x-auth.select name="package_id" label="Paket Soal Khusus Akbar" required>
                @foreach ($packages as $pkg)
                    <option value="{{ $pkg->id }}" @selected((string) old('package_id', $akbar->package_id) === (string) $pkg->id)>
                        {{ $pkg->name }} ({{ strtoupper($pkg->type) }} · {{ $pkg->status === 'published' ? 'Terbit' : 'Draft' }})
                    </option>
                @endforeach
            </x-auth.select>
            @if ($hasRegistrants)
                <p class="text-xs text-slate-muted">
                    Try Out Akbar ini sudah memiliki pendaftar sehingga paket soal tidak dapat diganti.
                </p>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="starts_at"
                    type="datetime-local"
                    label="Jadwal Buka Ujian (WIB)"
                    :value="$startsValue"
                    required
                />

                <x-auth.input
                    name="ends_at"
                    type="datetime-local"
                    label="Jadwal Selesai Ujian (WIB)"
                    :value="$endsValue"
                    required
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-auth.input
                    name="price"
                    type="number"
                    min="0"
                    label="Harga Pendaftaran (Rp)"
                    :value="old('price', $akbar->price)"
                    required
                />

                <x-auth.input
                    name="discount_amount"
                    type="number"
                    min="0"
                    label="Potongan Harga (Rp)"
                    :value="old('discount_amount', $akbar->discount_amount)"
                />

                <x-auth.select name="status" label="Status" required>
                    <option value="draft" @selected(old('status', $akbar->status) === 'draft')>Draft</option>
                    <option value="published" @selected(old('status', $akbar->status) === 'published')>Terbit</option>
                </x-auth.select>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-auth.button :full-width="false" loading-text="Menyimpan...">
                    Simpan Perubahan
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
