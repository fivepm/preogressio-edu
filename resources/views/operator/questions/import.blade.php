<x-auth.layout
    title="Import Soal Excel"
    description="Unduh template Excel, periksa pratinjau dan error per baris, lalu impor soal sebagai draft."
    max-width="max-w-6xl"
>
    <x-slot:headerActions>
        <a
            href="{{ route('operator.questions.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Bank Soal
        </a>
    </x-slot:headerActions>

    <div class="space-y-6">
        <x-operator.nav active="import" />

        @if (session('status'))
            <x-auth.alert type="success">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        @if (session('error'))
            <x-auth.alert type="error">
                {{ session('error') }}
            </x-auth.alert>
        @endif

        @if ($errors->any())
            <x-auth.alert type="error">
                <ul class="list-disc space-y-1 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-auth.alert>
        @endif

        <x-auth.card
            title="Import Soal dari Excel (.xlsx)"
            subtitle="Semua hasil import otomatis berstatus Draft. Gambar soal, opsi, dan pembahasan ditambahkan secara manual melalui Editor Soal."
        >
            <div class="flex flex-col gap-4 rounded-xl border border-line bg-mist p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1 text-sm">
                    <p class="font-semibold text-heading">Langkah 1: Unduh Template Resmi</p>
                    <p class="text-xs text-slate-body">
                        Template sudah berisi contoh baris TWK dan TKP serta sheet Panduan dengan daftar nama sub materi yang valid.
                    </p>
                </div>
                <a
                    href="{{ route('operator.questions.import.template') }}"
                    class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-ice"
                >
                    Unduh Template (.xlsx)
                </a>
            </div>

            <form
                method="POST"
                action="{{ route('operator.questions.import.preview') }}"
                enctype="multipart/form-data"
                data-loading-form
                class="mt-5 space-y-4"
            >
                @csrf

                <div class="space-y-1.5">
                    <label for="excel-file" class="block text-sm font-semibold text-navy-ink">
                        Langkah 2: Unggah File Excel untuk Pratinjau (maksimal 5 MB)
                    </label>
                    <input
                        id="excel-file"
                        type="file"
                        name="file"
                        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        required
                        class="block w-full rounded-lg border border-line bg-surface p-2 text-sm text-slate-body file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                    >
                </div>

                <div class="sm:w-fit">
                    <x-auth.button :full-width="false" loading-text="Memeriksa file Excel...">
                        Periksa &amp; Tampilkan Pratinjau
                    </x-auth.button>
                </div>
            </form>
        </x-auth.card>

        @if (is_array($preview))
            <x-auth.card
                title="Pratinjau Hasil Pemeriksaan Excel"
                subtitle="Periksa setiap baris sebelum mengonfirmasi import. Hanya baris berstatus Valid yang akan disimpan sebagai Draft."
            >
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-line bg-mist p-4">
                        <p class="text-xs font-semibold text-slate-muted">Total Baris Diperiksa</p>
                        <p class="mt-1 font-display text-2xl font-bold text-heading tabular-nums">{{ $preview['total_count'] }}</p>
                    </div>
                    <div class="rounded-xl border border-status-success-border bg-status-success-bg p-4">
                        <p class="text-xs font-semibold text-status-success-fg">Baris Valid (Siap Impor Draft)</p>
                        <p class="mt-1 font-display text-2xl font-bold text-status-success-fg tabular-nums">{{ $preview['valid_count'] }}</p>
                    </div>
                    <div class="rounded-xl border border-status-error-border bg-status-error-bg p-4">
                        <p class="text-xs font-semibold text-status-error-fg">Baris Error (Dilewati)</p>
                        <p class="mt-1 font-display text-2xl font-bold text-status-error-fg tabular-nums">{{ $preview['error_count'] }}</p>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto rounded-xl border border-line">
                    <table class="min-w-full divide-y divide-line text-left text-xs">
                        <thead class="bg-mist text-heading">
                            <tr>
                                <th class="px-3.5 py-2.5 font-semibold">Baris</th>
                                <th class="px-3.5 py-2.5 font-semibold">Subtes / Sub Materi</th>
                                <th class="px-3.5 py-2.5 font-semibold">Cuplikan Soal</th>
                                <th class="px-3.5 py-2.5 font-semibold">Status &amp; Pesan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line bg-surface">
                            @foreach ($preview['rows'] as $row)
                                <tr>
                                    <td class="whitespace-nowrap px-3.5 py-3 font-mono font-semibold text-navy-ink tabular-nums">
                                        Baris {{ $row['row_number'] }}
                                    </td>
                                    <td class="whitespace-nowrap px-3.5 py-3 text-navy-ink">
                                        <span class="font-bold uppercase">{{ $row['data']['subtest'] ?: '-' }}</span>
                                        <span class="text-slate-muted">/</span>
                                        <span>{{ $row['data']['sub_material_name'] ?: '-' }}</span>
                                    </td>
                                    <td class="max-w-md px-3.5 py-3 text-slate-body">
                                        {{ $row['data']['body_preview'] ?: '-' }}
                                    </td>
                                    <td class="px-3.5 py-3">
                                        @if ($row['valid'])
                                            <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2 py-0.5 font-semibold text-status-success-fg">
                                                Valid (Draft)
                                            </span>
                                        @else
                                            <div class="space-y-1">
                                                <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2 py-0.5 font-semibold text-status-error-fg">
                                                    Error
                                                </span>
                                                <ul class="list-disc space-y-0.5 pl-4 text-status-error-fg">
                                                    @foreach ($row['errors'] as $err)
                                                        <li>{{ $err }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    @if ($preview['valid_count'] > 0)
                        <form method="POST" action="{{ route('operator.questions.import.confirm') }}" data-loading-form>
                            @csrf
                            <x-auth.button :full-width="false" loading-text="Mengimpor soal...">
                                Konfirmasi Import {{ $preview['valid_count'] }} Baris Valid sebagai Draft
                            </x-auth.button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('operator.questions.import.cancel') }}" data-loading-form>
                        @csrf
                        <x-auth.button variant="secondary" :full-width="false" loading-text="Membatalkan...">
                            Batalkan Pratinjau
                        </x-auth.button>
                    </form>
                </div>
            </x-auth.card>
        @endif
    </div>
</x-auth.layout>
