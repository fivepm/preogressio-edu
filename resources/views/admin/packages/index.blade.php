<x-auth.layout
    title="Kelola Paket Try Out"
    description="Panel admin untuk membuat, menyusun soal, dan menerbitkan paket try out SKD."
    max-width="max-w-5xl"
>
    <x-slot:headerActions>
        <form method="POST" action="{{ route('admin.logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar Admin
            </x-auth.button>
        </form>
    </x-slot:headerActions>

    <div class="space-y-6">
        <x-admin.nav active="packages" />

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

        @if (! empty($incompletePublishedPackages))
            <x-auth.alert type="warning">
                <p class="font-semibold">Perhatian: terdapat paket berstatus Terbit yang komposisi soalnya belum lengkap 30/35/45.</p>
                <p class="mt-1 text-xs">
                    Paket di bawah ini tidak diubah otomatis ke draft agar hak akses peserta yang sudah ada tetap aman. Silakan tinjau dan lengkapi soalnya secara manual:
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                    @foreach ($incompletePublishedPackages as $item)
                        <li>
                            <strong>{{ $item['package']->name }}</strong>
                            (TWK {{ $item['summary']['counts']['twk'] }}/30,
                            TIU {{ $item['summary']['counts']['tiu'] }}/35,
                            TKP {{ $item['summary']['counts']['tkp'] }}/45)
                        </li>
                    @endforeach
                </ul>
            </x-auth.alert>
        @endif

        <x-auth.card
            title="Tambah Paket Try Out"
            subtitle="Paket baru dibuat sebagai Draft terlebih dahulu agar Anda dapat menyusun 110 soal (30 TWK, 35 TIU, 45 TKP) sebelum diterbitkan."
        >
            <form method="POST" action="{{ route('admin.packages.store') }}" data-loading-form class="space-y-4">
                @csrf
                <input type="hidden" name="status" value="draft">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.input
                        name="name"
                        label="Nama paket"
                        placeholder="Contoh: Try Out SKD CPNS Batch 1"
                        required
                    />

                    <x-auth.input
                        name="slug"
                        label="Slug URL (opsional)"
                        placeholder="Kosongkan untuk dibuat otomatis"
                        hint="Huruf kecil, angka, dan tanda hubung."
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-auth.select name="type" label="Jenis ujian" required>
                        <option value="cpns" @selected(old('type', 'cpns') === 'cpns')>CPNS (Default 65/80/166)</option>
                        <option value="kedinasan" @selected(old('type') === 'kedinasan')>Sekolah Kedinasan (Default 65/80/156)</option>
                    </x-auth.select>

                    <x-auth.input
                        name="price"
                        label="Harga (Rupiah)"
                        type="number"
                        min="0"
                        step="1"
                        value="0"
                        hint="Isi 0 untuk paket gratis."
                        required
                    />

                    <x-auth.input
                        name="access_days"
                        label="Masa aktif (hari)"
                        type="number"
                        min="1"
                        step="1"
                        placeholder="Selamanya"
                        hint="Kosongkan agar akses berlaku selamanya."
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-auth.input
                        name="passing_twk"
                        label="Ambang batas TWK (opsional)"
                        type="number"
                        min="0"
                        max="150"
                        placeholder="Default: 65"
                    />
                    <x-auth.input
                        name="passing_tiu"
                        label="Ambang batas TIU (opsional)"
                        type="number"
                        min="0"
                        max="175"
                        placeholder="Default: 80"
                    />
                    <x-auth.input
                        name="passing_tkp"
                        label="Ambang batas TKP (opsional)"
                        type="number"
                        min="0"
                        max="225"
                        placeholder="CPNS 166 / Kedinasan 156"
                    />
                </div>

                <div class="space-y-1.5">
                    <label for="description" class="block text-sm font-semibold text-navy-ink">
                        Deskripsi singkat
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        placeholder="Jelaskan isi paket, jumlah try out, atau sasaran peserta."
                        class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="instructions" class="block text-sm font-semibold text-navy-ink">
                        Petunjuk persiapan ujian (opsional)
                    </label>
                    <textarea
                        id="instructions"
                        name="instructions"
                        rows="3"
                        placeholder="Tuliskan arahan sebelum peserta memulai try out (jika kosong, petunjuk standar SKD ditampilkan)."
                        class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >{{ old('instructions') }}</textarea>
                    @error('instructions')
                        <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                    @enderror
                </div>

                <x-auth.input
                    name="group_url"
                    label="Tautan Join Grup WhatsApp/Telegram (opsional)"
                    type="url"
                    placeholder="https://chat.whatsapp.com/..."
                    hint="Hanya tampil bagi peserta yang memiliki akses aktif."
                />

                <div class="pt-1 sm:w-fit">
                    <x-auth.button :full-width="false" loading-text="Menyimpan paket...">
                        Simpan Paket Draft
                    </x-auth.button>
                </div>
            </form>
        </x-auth.card>

        <x-auth.card
            title="Daftar Paket Try Out"
            subtitle="Kelola harga, ambang batas, susunan 110 soal, dan status terbit paket."
        >
            @if ($packages->isEmpty())
                <p class="rounded-xl border border-line bg-mist px-4 py-6 text-center text-sm text-slate-body">
                    Belum ada paket try out yang dibuat.
                </p>
            @else
                <div class="space-y-4">
                    @foreach ($packages as $package)
                        @php($pkgSummary = $summaries[$package->id] ?? null)
                        <div class="rounded-xl border border-line bg-surface p-4 sm:p-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="font-display text-base font-bold text-heading">
                                            {{ $package->name }}
                                        </h2>
                                        <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-navy-ink">
                                            {{ $package->typeLabel() }}
                                        </span>
                                        @if ($package->isPublished())
                                            <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                                Terbit
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-slate-muted">
                                                Draft
                                            </span>
                                        @endif
                                    </div>

                                    @if ($package->description)
                                        <p class="text-sm text-slate-body">{{ $package->description }}</p>
                                    @endif

                                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-muted">
                                        <span>Harga: <strong class="font-semibold text-navy-ink tabular-nums">{{ $package->formattedPrice() }}</strong></span>
                                        <span>Masa aktif: <strong class="font-semibold text-navy-ink">{{ $package->accessLabel() }}</strong></span>
                                        <span class="tabular-nums">Ambang: <strong class="font-semibold text-navy-ink">{{ $package->passing_twk }}/{{ $package->passing_tiu }}/{{ $package->passing_tkp }}</strong></span>
                                        @if ($pkgSummary)
                                            <span class="tabular-nums">
                                                Soal:
                                                <strong class="font-semibold text-navy-ink">
                                                    TWK {{ $pkgSummary['counts']['twk'] }}/30,
                                                    TIU {{ $pkgSummary['counts']['tiu'] }}/35,
                                                    TKP {{ $pkgSummary['counts']['tkp'] }}/45
                                                </strong>
                                            </span>
                                        @endif
                                        <span class="tabular-nums">Order: {{ $package->orders_count }} | Akses: {{ $package->entitlements_count }}</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a
                                        href="{{ route('admin.packages.questions.edit', $package) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                                    >
                                        Susun Soal
                                    </a>

                                    <a
                                        href="{{ route('admin.packages.edit', $package) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Ubah
                                    </a>

                                    @if ($package->orders_count === 0 && $package->entitlements_count === 0)
                                        <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" data-loading-form>
                                            @csrf
                                            @method('DELETE')
                                            <x-auth.button variant="danger" :full-width="false" loading-text="Menghapus...">
                                                Hapus
                                            </x-auth.button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-auth.card>
    </div>
</x-auth.layout>
