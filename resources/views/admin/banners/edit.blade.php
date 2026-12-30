<x-admin.layout
    title="Ubah Banner Promo"
    subtitle="Perbarui gambar, judul, tautan, urutan tampil, atau status aktif banner."
    description="Form ubah banner promo dashboard peserta."
    active="banners"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.banners.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Daftar Banner
        </a>
    </x-slot:headerActions>

    <div class="max-w-2xl">
        <x-auth.card title="Detail Banner">
            @if ($errors->any())
                <x-auth.alert type="error" class="mb-5">
                    <ul class="list-disc space-y-1 pl-4 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-auth.alert>
            @endif

            <form
                method="POST"
                action="{{ route('admin.banners.update', $banner) }}"
                enctype="multipart/form-data"
                data-loading-form
                class="space-y-5"
            >
                @csrf
                @method('PUT')

                @if ($banner->imageUrl())
                    <div class="space-y-2">
                        <p class="text-xs font-semibold text-slate-muted">Gambar Saat Ini</p>
                        <img
                            src="{{ $banner->imageUrl() }}"
                            alt="{{ $banner->title }}"
                            class="aspect-[16/5] w-full rounded-xl border border-line bg-mist object-cover"
                        >
                    </div>
                @endif

                <x-auth.input
                    name="title"
                    label="Judul / Keterangan Banner"
                    :value="old('title', $banner->title)"
                    required
                />

                <div class="space-y-1.5">
                    <label for="banner-image-edit" class="block text-sm font-semibold text-navy-ink">
                        Ganti Gambar Banner (opsional)
                    </label>
                    <input
                        id="banner-image-edit"
                        type="file"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        class="block w-full rounded-lg border border-line bg-surface p-2 text-xs text-slate-body file:mr-3 file:rounded-md file:border-0 file:bg-navy file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                    >
                    <p class="text-xs text-slate-muted">
                        Biarkan kosong jika tetap memakai gambar saat ini. Format JPG/PNG/WEBP maksimal 3 MB.
                    </p>
                </div>

                <x-auth.input
                    name="link_url"
                    label="Tautan Tujuan (opsional)"
                    placeholder="Contoh: /paket atau https://progressio.id/promo"
                    :value="old('link_url', $banner->link_url)"
                />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.input
                        name="sort_order"
                        type="number"
                        min="0"
                        max="9999"
                        label="Urutan Tampil"
                        :value="old('sort_order', (string) $banner->sort_order)"
                    />

                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-navy-ink">
                            <input type="hidden" name="is_active" value="0">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                @checked(old('is_active', $banner->is_active))
                                class="h-4 w-4 rounded border-line"
                            >
                            <span>Status Aktif</span>
                        </label>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <x-auth.button :full-width="false" loading-text="Menyimpan...">
                        Simpan Perubahan
                    </x-auth.button>
                    <a
                        href="{{ route('admin.banners.index') }}"
                        class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 text-sm font-semibold text-heading hover:bg-mist"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </x-auth.card>
    </div>
</x-admin.layout>
