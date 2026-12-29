@props(['brand', 'contact', 'navigation', 'cta', 'waUrl'])

<footer class="border-t-4 border-gold bg-navy text-white dark:bg-[#040E1A]">
    <div class="mx-auto w-full px-5 py-14 sm:px-8 sm:py-16 lg:px-12 xl:px-16">
        <div class="flex flex-col items-start justify-between gap-6 border-b border-white/15 pb-12 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <h2 class="text-2xl leading-tight font-bold text-white sm:text-3xl">
                    {{ $cta['title'] }}
                </h2>
                <p class="mt-3 text-base leading-relaxed text-white/85">
                    {{ $cta['subtitle'] }}
                </p>
            </div>

            <a
                href="{{ $waUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-lg bg-yellow px-6 py-3 text-sm font-bold text-navy transition-colors hover:bg-gold-deep active:translate-y-px sm:text-base"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                </svg>
                <span>{{ $cta['button_label'] }}</span>
            </a>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-8 md:grid-cols-12">
            <div class="md:col-span-5">
                <div class="inline-block rounded-lg bg-white px-3.5 py-2">
                    <img
                        src="{{ asset($brand['logo_path']) }}"
                        alt="{{ $brand['name'] }}"
                        width="{{ $brand['logo_width'] }}"
                        height="{{ $brand['logo_height'] }}"
                        class="h-8 w-auto"
                    >
                </div>
                <p class="mt-4 text-sm font-semibold text-white">
                    {{ $brand['tagline'] }}
                </p>
                <p class="mt-2 max-w-sm text-sm leading-relaxed text-white/75">
                    Bimbingan belajar SKD dan persiapan seleksi sekolah kedinasan untuk siswa SMA, lulusan, dan pendampingan progres bersama orang tua.
                </p>
            </div>

            <div class="md:col-span-3">
                <h3 class="text-sm font-bold text-white">Navigasi</h3>
                <ul class="mt-3 space-y-2">
                    @foreach ($navigation as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                class="inline-flex min-h-9 items-center text-sm text-white/80 transition-colors hover:text-yellow"
                            >
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="md:col-span-4">
                <h3 class="text-sm font-bold text-white">Kontak</h3>
                <dl class="mt-3 space-y-2 text-sm text-white/80">
                    <div>
                        <dt class="inline font-semibold text-white">WhatsApp: </dt>
                        <dd class="inline">{{ $contact['whatsapp_display'] }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-semibold text-white">Instagram: </dt>
                        <dd class="inline">{{ $contact['instagram'] }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-semibold text-white">Email: </dt>
                        <dd class="inline">{{ $contact['email'] }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-semibold text-white">Lokasi: </dt>
                        <dd class="inline">{{ $contact['address'] }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-semibold text-white">Jam layanan: </dt>
                        <dd class="inline">{{ $contact['hours'] }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="mt-10 border-t border-white/15 pt-6 text-xs text-white/70">
            <p>&copy; {{ date('Y') }} {{ $brand['name'] }}. Seluruh hak cipta dilindungi.</p>
        </div>
    </div>
</footer>
