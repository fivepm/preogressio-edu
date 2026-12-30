@php
    $openCreateModal = $errors->any() && old('_form') === 'create_banner';
@endphp

<x-admin.layout
    title="Banner Promo"
    subtitle="Atur gambar promo atau informasi yang tampil di bagian atas Dashboard Peserta. Jika lebih dari 1 banner aktif, slide akan bergeser otomatis."
    description="Panel admin untuk mengelola banner promo dashboard peserta."
    active="banners"
>
    <x-slot:headerActions>
        <button
            type="button"
            data-modal-open="modal-create-banner"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Banner</span>
        </button>
    </x-slot:headerActions>

    @if ($banners->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada banner promo</p>
            <p class="mt-1 text-sm text-slate-body">
                Tambahkan satu atau lebih gambar promo/info (disarankan rasio lebar 16:5, misalnya 1600x500 px) untuk ditampilkan di Dashboard Peserta.
            </p>
            <div class="mt-5">
                <button
                    type="button"
                    data-modal-open="modal-create-banner"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                >
                    Tambah Banner Pertama
                </button>
            </div>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar banner promo" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Pratinjau</th>
                        <th scope="col">Judul &amp; Tautan</th>
                        <th scope="col">Urutan</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($banners as $banner)
                        <tr>
                            <td class="w-48">
                                @if ($banner->imageUrl())
                                    <img
                                        src="{{ $banner->imageUrl() }}"
                                        alt="{{ $banner->title }}"
                                        class="aspect-[16/5] w-44 rounded-lg border border-line bg-mist object-cover"
                                        loading="lazy"
                                    >
                                @endif
                            </td>
                            <td class="min-w-48">
                                <p class="font-semibold text-navy-ink">{{ $banner->title }}</p>
                                @if ($banner->safeLinkUrl())
                                    <p class="mt-1 truncate text-xs text-slate-muted" title="{{ $banner->safeLinkUrl() }}">
                                        Tautan: {{ $banner->safeLinkUrl() }}
                                    </p>
                                @else
                                    <p class="mt-1 text-xs text-slate-muted">Tanpa tautan klik</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs font-semibold text-heading tabular-nums">
                                {{ $banner->sort_order }}
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($banner->is_active)
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-slate-muted">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('admin.banners.edit', $banner) }}"
                                        class="inline-flex min-h-8 items-center rounded-md border border-line px-2.5 py-1 text-xs font-semibold text-heading hover:bg-mist"
                                    >
                                        Ubah
                                    </a>

                                    <form method="POST" action="{{ route('admin.banners.toggle', $banner) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-8 items-center rounded-md border border-line px-2.5 py-1 text-xs font-semibold text-heading hover:bg-mist"
                                        >
                                            {{ $banner->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.banners.destroy', $banner) }}"
                                        onsubmit="return confirm('Hapus banner &quot;{{ e($banner->title) }}&quot;?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-8 items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-1 text-xs font-semibold text-status-error-fg hover:opacity-90"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Modal Tambah Banner --}}
    <dialog
        id="modal-create-banner"
        aria-labelledby="modal-create-banner-title"
        @if ($openCreateModal) data-auto-open="true" @endif
        class="progressio-modal m-auto w-[min(94vw,34rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-2xl"
    >
        <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
            <div>
                <h2 id="modal-create-banner-title" class="font-display text-base font-bold text-heading">
                    Tambah Banner Promo
                </h2>
                <p class="mt-0.5 text-xs text-slate-muted">
                    Disarankan gambar lebar rasio 16:5 (mis. 1600x500 px), format JPG/PNG/WEBP maks. 3 MB.
                </p>
            </div>
            <button
                type="button"
                data-modal-close
                aria-label="Tutup modal"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form
            method="POST"
            action="{{ route('admin.banners.store') }}"
            enctype="multipart/form-data"
            data-loading-form
            class="space-y-4 p-5"
        >
            @csrf
            <input type="hidden" name="_form" value="create_banner">

            @if ($openCreateModal)
                <x-auth.alert type="error">
                    <ul class="list-disc space-y-1 pl-4 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-auth.alert>
            @endif

            <x-auth.input
                name="title"
                label="Judul / Keterangan Banner"
                placeholder="Contoh: Promo Paket Try Out SKD 2026"
                :value="$openCreateModal ? old('title') : ''"
                required
            />

            <div class="space-y-1.5">
                <label for="banner-image-create" class="block text-sm font-semibold text-navy-ink">
                    Gambar Banner <span class="text-status-error-fg">*</span>
                </label>
                <input
                    id="banner-image-create"
                    type="file"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    required
                    class="block w-full rounded-lg border border-line bg-surface p-2 text-xs text-slate-body file:mr-3 file:rounded-md file:border-0 file:bg-navy file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                >
            </div>

            <x-auth.input
                name="link_url"
                label="Tautan Tujuan (opsional)"
                placeholder="Contoh: /paket atau https://progressio.id/promo"
                :value="$openCreateModal ? old('link_url') : ''"
                hint="Kosongkan jika banner hanya berupa informasi tanpa klik."
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="sort_order"
                    type="number"
                    min="0"
                    max="9999"
                    label="Urutan Tampil"
                    :value="$openCreateModal ? old('sort_order', '0') : '0'"
                    hint="Angka lebih kecil tampil lebih dulu."
                />

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-navy-ink">
                        <input
                            type="hidden"
                            name="is_active"
                            value="0"
                        >
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked($openCreateModal ? old('is_active', true) : true)
                            class="h-4 w-4 rounded border-line"
                        >
                        <span>Tampilkan langsung (Aktif)</span>
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <button
                    type="button"
                    data-modal-close
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
                <x-auth.button :full-width="false" loading-text="Menyimpan...">
                    Simpan Banner
                </x-auth.button>
            </div>
        </form>
    </dialog>
</x-admin.layout>
