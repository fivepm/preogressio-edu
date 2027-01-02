<x-admin.layout
    title="Kelola Video Pembelajaran"
    :subtitle="$video->title"
    active="videos"
>
    <x-slot:headerActions>
        <form method="POST" action="{{ route('admin.videos.sync-status', $video) }}">
            @csrf
            <button
                type="submit"
                class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-heading hover:bg-mist"
            >
                Cek Status di Bunny
            </button>
        </form>
        <a
            href="{{ route('admin.videos.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-heading hover:bg-mist"
        >
            Kembali
        </a>
    </x-slot:headerActions>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-line bg-surface p-4">
            <p class="text-xs font-medium text-slate-muted">Status Encoding</p>
            <p class="mt-1 text-base font-bold text-heading">{{ $video->encodingStatusLabel() }} ({{ $video->encode_progress }}%)</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-4">
            <p class="text-xs font-medium text-slate-muted">Durasi</p>
            <p class="mt-1 text-base font-bold tabular-nums text-heading">{{ $video->formattedDuration() }}</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-4">
            <p class="text-xs font-medium text-slate-muted">Status Terbit</p>
            <p class="mt-1 text-base font-bold text-heading">{{ $video->statusLabel() }}</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-4">
            <p class="text-xs font-medium text-slate-muted">Bunny Video ID</p>
            <p class="mt-1 truncate font-mono text-xs font-semibold text-heading">{{ $video->bunny_video_id }}</p>
        </div>
    </section>

    <form
        method="POST"
        action="{{ route('admin.videos.update', $video) }}"
        class="space-y-6 rounded-2xl border border-line bg-surface p-5 sm:p-6"
    >
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="subtest" class="block text-sm font-semibold text-heading">Subtes</label>
                <select
                    id="subtest"
                    name="subtest"
                    required
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="twk" @selected(old('subtest', $video->subtest) === 'twk')>TWK</option>
                    <option value="tiu" @selected(old('subtest', $video->subtest) === 'tiu')>TIU</option>
                    <option value="tkp" @selected(old('subtest', $video->subtest) === 'tkp')>TKP</option>
                </select>
                @error('subtest') <p class="mt-1 text-xs text-status-error-fg">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sub_material_id" class="block text-sm font-semibold text-heading">Sub Materi</label>
                <select
                    id="sub_material_id"
                    name="sub_material_id"
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="">Umum / Tanpa sub materi khusus</option>
                    @foreach ($subMaterials as $sm)
                        <option value="{{ $sm->id }}" @selected((int) old('sub_material_id', $video->sub_material_id) === $sm->id)>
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
                    value="{{ old('title', $video->title) }}"
                    required
                    maxlength="200"
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                @error('title') <p class="mt-1 text-xs text-status-error-fg">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="block text-sm font-semibold text-heading">Deskripsi</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >{{ old('description', $video->description) }}</textarea>
            </div>

            <div>
                <label for="sort_order" class="block text-sm font-semibold text-heading">Urutan Tampil</label>
                <input
                    id="sort_order"
                    type="number"
                    name="sort_order"
                    value="{{ old('sort_order', $video->sort_order) }}"
                    min="0"
                    max="99999"
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm tabular-nums text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
            </div>

            <div>
                <label for="status" class="block text-sm font-semibold text-heading">Status Terbit</label>
                <select
                    id="status"
                    name="status"
                    class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="draft" @selected(old('status', $video->status) === 'draft')>Draft</option>
                    <option value="published" @selected(old('status', $video->status) === 'published') @disabled(! $video->canBePublished())>
                        Terbit @if (! $video->canBePublished()) (Tunggu encoding selesai) @endif
                    </option>
                </select>
                @error('status') <p class="mt-1 text-xs text-status-error-fg">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 border-t border-line pt-5 lg:grid-cols-3">
            <div>
                <p class="text-sm font-semibold text-heading">Tautan Paket Try Out</p>
                <div class="mt-2 max-h-48 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-mist p-3">
                    @php($pkgSelected = old('package_ids', $selectedPackageIds))
                    @forelse ($packages as $pkg)
                        <label class="flex items-start gap-2 text-xs text-navy-ink">
                            <input type="checkbox" name="package_ids[]" value="{{ $pkg->id }}" @checked(in_array($pkg->id, $pkgSelected)) class="mt-0.5 rounded border-line">
                            <span>{{ $pkg->name }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-muted">Belum ada paket try out.</p>
                    @endforelse
                </div>
            </div>

            <div>
                <p class="text-sm font-semibold text-heading">Tautan Paket Belajar (Bundling)</p>
                <div class="mt-2 max-h-48 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-mist p-3">
                    @php($bundleSelected = old('bundle_ids', $selectedBundleIds))
                    @forelse ($bundles as $bundle)
                        <label class="flex items-start gap-2 text-xs text-navy-ink">
                            <input type="checkbox" name="bundle_ids[]" value="{{ $bundle->id }}" @checked(in_array($bundle->id, $bundleSelected)) class="mt-0.5 rounded border-line">
                            <span>{{ $bundle->name }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-muted">Belum ada paket belajar.</p>
                    @endforelse
                </div>
            </div>

            <div>
                <p class="text-sm font-semibold text-heading">Tautan Kelas Offline</p>
                <div class="mt-2 max-h-48 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-mist p-3">
                    @php($classSelected = old('offline_class_ids', $selectedClassIds))
                    @forelse ($offlineClasses as $cls)
                        <label class="flex items-start gap-2 text-xs text-navy-ink">
                            <input type="checkbox" name="offline_class_ids[]" value="{{ $cls->id }}" @checked(in_array($cls->id, $classSelected)) class="mt-0.5 rounded border-line">
                            <span>{{ $cls->name }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-muted">Belum ada kelas offline.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
            <button
                type="submit"
                class="inline-flex min-h-11 items-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
            >
                Simpan Perubahan
            </button>
        </div>
    </form>
</x-admin.layout>
