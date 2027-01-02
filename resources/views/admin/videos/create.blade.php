<x-admin.layout
    title="Upload Video Pembelajaran"
    subtitle="File video diunggah langsung dari browser ke Bunny Stream lewat protokol TUS (mendukung resume)."
    active="videos"
>
    @push('scripts')
        @vite(['resources/js/video-upload.js'])
    @endpush

    <x-slot:headerActions>
        <a
            href="{{ route('admin.videos.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-heading hover:bg-mist"
        >
            Kembali ke Daftar Video
        </a>
    </x-slot:headerActions>

    @if (! $bunnyConfigured)
        <x-auth.alert type="error">
            Konfigurasi BUNNY_LIBRARY_ID dan BUNNY_API_KEY belum diisi di .env. Upload ke Bunny Stream belum dapat dijalankan.
        </x-auth.alert>
    @endif

    <form
        data-bunny-upload-form
        data-init-url="{{ route('admin.videos.init-upload') }}"
        class="space-y-6 rounded-2xl border border-line bg-surface p-5 sm:p-6"
    >
        @csrf

        <div data-upload-error class="hidden rounded-xl border border-status-error-border bg-status-error-bg px-4 py-3 text-sm font-medium text-status-error-fg"></div>

        <div data-upload-success class="hidden rounded-xl border border-status-success-border bg-status-success-bg px-4 py-3 text-sm text-status-success-fg">
            <p class="font-semibold">Upload video ke Bunny Stream selesai.</p>
            <p class="mt-1">Tunggu proses encoding selesai (status Siap) sebelum menerbitkan video ini.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a
                    data-upload-edit-link
                    href="{{ route('admin.videos.index') }}"
                    class="inline-flex min-h-10 items-center rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white dark:bg-yellow dark:text-navy"
                >
                    Buka Halaman Kelola Video
                </a>
                <a
                    href="{{ route('admin.videos.create') }}"
                    class="inline-flex min-h-10 items-center rounded-lg border border-line bg-surface px-4 py-2 text-xs font-semibold text-heading"
                >
                    Upload Video Lain
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="subtest" class="block text-sm font-semibold text-heading">Subtes</label>
                <select
                    id="subtest"
                    name="subtest"
                    required
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="twk">TWK</option>
                    <option value="tiu">TIU</option>
                    <option value="tkp">TKP</option>
                </select>
            </div>

            <div>
                <label for="sub_material_id" class="block text-sm font-semibold text-heading">Sub Materi (Opsional)</label>
                <select
                    id="sub_material_id"
                    name="sub_material_id"
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="">Umum / Tanpa sub materi khusus</option>
                    @foreach ($subMaterials as $sm)
                        <option value="{{ $sm->id }}" data-subtest="{{ $sm->subtest }}">
                            {{ strtoupper($sm->subtest) }} - {{ $sm->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="title" class="block text-sm font-semibold text-heading">Judul Video</label>
                <input
                    id="title"
                    type="text"
                    name="title"
                    required
                    maxlength="200"
                    placeholder="Contoh: Pembahasan Trik Cepat Silogisme TIU"
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="block text-sm font-semibold text-heading">Deskripsi (Opsional)</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Ringkasan materi yang dibahas dalam video..."
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                ></textarea>
            </div>

            <div>
                <label for="sort_order" class="block text-sm font-semibold text-heading">Urutan Tampil</label>
                <input
                    id="sort_order"
                    type="number"
                    name="sort_order"
                    value="0"
                    min="0"
                    max="99999"
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm tabular-nums text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
            </div>

            <div>
                <label for="video_file" class="block text-sm font-semibold text-heading">File Video (MP4 / MOV / MKV / WebM)</label>
                <input
                    id="video_file"
                    type="file"
                    accept="video/*"
                    data-video-file
                    required
                    class="mt-1.5 block w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-navy-ink file:mr-3 file:rounded-md file:border-0 file:bg-mist file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-heading"
                >
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 border-t border-line pt-5 lg:grid-cols-3">
            <div>
                <p class="text-sm font-semibold text-heading">Tautkan ke Paket Try Out</p>
                <p class="mt-0.5 text-xs text-slate-muted">Pemilik paket terpilih dapat menonton video ini.</p>
                <div class="mt-2 max-h-48 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-mist p-3">
                    @forelse ($packages as $pkg)
                        <label class="flex items-start gap-2 text-xs text-navy-ink">
                            <input type="checkbox" name="package_ids[]" value="{{ $pkg->id }}" class="mt-0.5 rounded border-line">
                            <span>{{ $pkg->name }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-muted">Belum ada paket try out.</p>
                    @endforelse
                </div>
            </div>

            <div>
                <p class="text-sm font-semibold text-heading">Tautkan ke Paket Belajar (Bundling)</p>
                <p class="mt-0.5 text-xs text-slate-muted">Pemilik bundling terpilih dapat menonton video ini.</p>
                <div class="mt-2 max-h-48 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-mist p-3">
                    @forelse ($bundles as $bundle)
                        <label class="flex items-start gap-2 text-xs text-navy-ink">
                            <input type="checkbox" name="bundle_ids[]" value="{{ $bundle->id }}" class="mt-0.5 rounded border-line">
                            <span>{{ $bundle->name }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-muted">Belum ada paket belajar.</p>
                    @endforelse
                </div>
            </div>

            <div>
                <p class="text-sm font-semibold text-heading">Tautkan ke Kelas Offline</p>
                <p class="mt-0.5 text-xs text-slate-muted">Peserta kelas terpilih dapat menonton selama masa aktif kelas.</p>
                <div class="mt-2 max-h-48 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-mist p-3">
                    @forelse ($offlineClasses as $cls)
                        <label class="flex items-start gap-2 text-xs text-navy-ink">
                            <input type="checkbox" name="offline_class_ids[]" value="{{ $cls->id }}" class="mt-0.5 rounded border-line">
                            <span>{{ $cls->name }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-muted">Belum ada kelas offline.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div data-upload-progress-wrap class="hidden space-y-2 rounded-xl border border-line bg-mist p-4">
            <div class="flex items-center justify-between gap-2 text-xs font-semibold text-heading">
                <span data-upload-status>Menyiapkan upload...</span>
                <span data-upload-progress-percent class="tabular-nums">0.0%</span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface">
                <div data-upload-progress-bar class="h-full rounded-full bg-navy transition-all duration-150 dark:bg-yellow" style="width: 0%"></div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button
                type="submit"
                data-upload-start
                @disabled(! $bunnyConfigured)
                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark disabled:cursor-not-allowed disabled:opacity-50 dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
            >
                Mulai Upload ke Bunny Stream
            </button>

            <button
                type="button"
                data-upload-pause
                class="hidden min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-semibold text-heading hover:bg-mist"
            >
                Jeda Upload
            </button>

            <button
                type="button"
                data-upload-resume
                class="hidden min-h-11 items-center justify-center rounded-lg bg-yellow px-4 py-2.5 text-sm font-semibold text-navy hover:bg-gold-deep"
            >
                Lanjutkan Upload
            </button>
        </div>
    </form>
</x-admin.layout>
