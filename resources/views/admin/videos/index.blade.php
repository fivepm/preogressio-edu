<x-admin.layout
    title="Video Pembelajaran"
    subtitle="Kelola video bonus Bunny Stream yang ditautkan ke paket try out, bundling, atau kelas offline."
    active="videos"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.videos.create') }}"
            class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Upload Video</span>
        </a>
    </x-slot:headerActions>

    @if (! $bunnyConfigured)
        <x-auth.alert type="error">
            Konfigurasi Bunny Stream (BUNNY_LIBRARY_ID dan BUNNY_API_KEY) belum diisi di .env. Lengkapi konfigurasi server sebelum mengunggah atau memeriksa status video.
        </x-auth.alert>
    @endif

    <section class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
        <form method="GET" action="{{ route('admin.videos.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div>
                <label for="filter-q" class="block text-xs font-semibold text-slate-muted">Cari judul</label>
                <input
                    id="filter-q"
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Judul video..."
                    class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
            </div>

            <div>
                <label for="filter-subtest" class="block text-xs font-semibold text-slate-muted">Subtes</label>
                <select
                    id="filter-subtest"
                    name="subtest"
                    class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="">Semua subtes</option>
                    <option value="twk" @selected($filters['subtest'] === 'twk')>TWK</option>
                    <option value="tiu" @selected($filters['subtest'] === 'tiu')>TIU</option>
                    <option value="tkp" @selected($filters['subtest'] === 'tkp')>TKP</option>
                </select>
            </div>

            <div>
                <label for="filter-status" class="block text-xs font-semibold text-slate-muted">Status terbit</label>
                <select
                    id="filter-status"
                    name="status"
                    class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="">Semua status</option>
                    <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                    <option value="published" @selected($filters['status'] === 'published')>Terbit</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy"
                >
                    Terapkan
                </button>
                <a
                    href="{{ route('admin.videos.index') }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-3 py-2 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Reset
                </a>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-line bg-surface">
        @if ($videos->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-semibold text-heading">Belum ada video pembelajaran.</p>
                <p class="mt-1 text-sm text-slate-muted">Klik tombol Upload Video untuk mengunggah video langsung ke Bunny Stream.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-mist text-xs font-semibold text-slate-muted">
                        <tr>
                            <th class="px-4 py-3">Urutan</th>
                            <th class="px-4 py-3">Judul & Materi</th>
                            <th class="px-4 py-3">Durasi</th>
                            <th class="px-4 py-3">Encoding Bunny</th>
                            <th class="px-4 py-3">Tautan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($videos as $video)
                            <tr class="hover:bg-mist/60">
                                <td class="px-4 py-3 font-semibold tabular-nums text-heading">{{ $video->sort_order }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-heading">{{ $video->title }}</p>
                                    <p class="mt-0.5 text-xs text-slate-muted">
                                        {{ $video->subtestLabel() }}
                                        @if ($video->subMaterial)
                                            &middot; {{ $video->subMaterial->name }}
                                        @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-slate-body">{{ $video->formattedDuration() }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $encBadge = match ($video->encoding_status) {
                                            'ready' => 'border-status-success-border bg-status-success-bg text-status-success-fg',
                                            'failed' => 'border-status-error-border bg-status-error-bg text-status-error-fg',
                                            default => 'border-line bg-mist text-heading',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $encBadge }}">
                                        {{ $video->encodingStatusLabel() }} ({{ $video->encode_progress }}%)
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-body">
                                    <span class="tabular-nums">{{ $video->packages_count }} paket</span>,
                                    <span class="tabular-nums">{{ $video->bundles_count }} bundling</span>,
                                    <span class="tabular-nums">{{ $video->offline_classes_count }} kelas</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $video->isPublished() ? 'border-status-success-border bg-status-success-bg text-status-success-fg' : 'border-line bg-mist text-slate-muted' }}">
                                        {{ $video->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <form method="POST" action="{{ route('admin.videos.sync-status', $video) }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-line px-2.5 py-1 text-xs font-semibold text-heading hover:bg-mist"
                                            >
                                                Cek Status
                                            </button>
                                        </form>
                                        <a
                                            href="{{ route('admin.videos.edit', $video) }}"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-line px-2.5 py-1 text-xs font-semibold text-heading hover:bg-mist"
                                        >
                                            Ubah
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.videos.destroy', $video) }}"
                                            onsubmit="return confirm('Hapus video ini dari aplikasi dan Bunny Stream?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-status-error-border bg-status-error-bg px-2.5 py-1 text-xs font-semibold text-status-error-fg hover:opacity-90"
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

            <div class="border-t border-line px-4 py-3">
                {{ $videos->links() }}
            </div>
        @endif
    </section>
</x-admin.layout>
