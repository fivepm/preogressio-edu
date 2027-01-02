<x-admin.layout
    title="Kelas Offline"
    subtitle="Kelola jadwal kelas tatap muka, kuota kursi, paket try out & video termasuk, serta peserta."
    active="classes"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.classes.create') }}"
            class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <span>Tambah Kelas Offline</span>
        </a>
    </x-slot:headerActions>

    <section class="overflow-hidden rounded-2xl border border-line bg-surface">
        @if ($classes->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-semibold text-heading">Belum ada kelas offline.</p>
                <p class="mt-1 text-sm text-slate-muted">Klik Tambah Kelas Offline untuk membuat jadwal baru.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-mist text-xs font-semibold text-slate-muted">
                        <tr>
                            <th class="px-4 py-3">Nama & Lokasi</th>
                            <th class="px-4 py-3">Periode & Jadwal</th>
                            <th class="px-4 py-3">Kuota</th>
                            <th class="px-4 py-3">Harga</th>
                            <th class="px-4 py-3">Bonus</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($classes as $cls)
                            <tr class="hover:bg-mist/60">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-heading">{{ $cls->name }}</p>
                                    <p class="mt-0.5 text-xs text-slate-muted">{{ $cls->location }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-body">
                                    <p class="font-medium text-heading">{{ $cls->schedule }}</p>
                                    <p class="mt-0.5 tabular-nums text-slate-muted">
                                        {{ $cls->starts_at->translatedFormat('d M Y') }} s/d {{ $cls->ends_at->translatedFormat('d M Y') }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-heading font-semibold">
                                    {{ $cls->active_participants_count }} / {{ $cls->quota }}
                                </td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-heading">{{ $cls->formattedPrice() }}</td>
                                <td class="px-4 py-3 text-xs text-slate-body tabular-nums">
                                    {{ $cls->packages_count }} paket, {{ $cls->videos_count }} video
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $cls->isPublished() ? 'border-status-success-border bg-status-success-bg text-status-success-fg' : 'border-line bg-mist text-slate-muted' }}">
                                        {{ $cls->isPublished() ? 'Terbit' : 'Draft' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('admin.classes.show', $cls) }}"
                                            class="inline-flex min-h-9 items-center rounded-lg bg-navy px-2.5 py-1 text-xs font-semibold text-white hover:bg-navy-dark dark:bg-yellow dark:text-navy"
                                        >
                                            Detail & Peserta
                                        </a>
                                        <a
                                            href="{{ route('admin.classes.edit', $cls) }}"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-line px-2.5 py-1 text-xs font-semibold text-heading hover:bg-mist"
                                        >
                                            Ubah
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.classes.destroy', $cls) }}"
                                            onsubmit="return confirm('Hapus kelas offline ini?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-status-error-border bg-status-error-bg px-2.5 py-1 text-xs font-semibold text-status-error-fg"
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
                {{ $classes->links() }}
            </div>
        @endif
    </section>
</x-admin.layout>
