# DESIGN.md — Progressio Edu Solutions

Dokumen sumber kebenaran (*design direction*) untuk identitas visual, sistem warna (tema terang & tema gelap), tipografi, dan ritme tata letak web **Progressio Edu Solutions**.

---

## 1. Identitas & Karakter Brand

- **Nama Brand**: Progressio Edu Solutions
- **Tagline**: `Progress Today, Success Tomorrow`
- **Audiens**: Siswa SMA, lulusan (*gap year*) yang mempersiapkan SKD & seleksi sekolah kedinasan, serta orang tua yang memantau progres belajar.
- **Kepribadian Visual**: Tegas, terstruktur, hangat, dan jujur. Tanpa klaim berlebihan, tanpa elemen dekoratif generik, dan selalu mengutamakan keterbacaan materi ujian.
- **Motif Identitas**: Lengkungan panah naik berwarna emas (`#F4A93C`) dan tiga batang progres bertingkat dari logo huruf `P` Progressio.
- **Dial Liveliness**: `ENERGY 2 / RHYTHM 3 / MOTION 2`

---

## 2. Palet Warna Brand (Inti)

Diambil langsung dari logo resmi (`public/images/logo.png`).

| Token | Hex | Peran |
|---|---|---|
| `navy` | `#003461` | Warna primer brand: judul (mode terang), tombol utama, latar hero & footer |
| `navy-dark` | `#002342` | Hover tombol navy, header simulasi CAT, kedalaman gradien hero |
| `gold` | `#F4A93C` | Aksen sekunder: jalur panah SVG Alur Belajar, garis aksen, focus ring keyboard |
| `yellow` | `#FBBC30` | Highlight & tombol CTA di atas latar navy/gelap (wajib berpasangan dengan teks `#003461`) |
| `gold-deep` | `#E49A39` | State hover tombol kuning dan aksen penekanan |

### Aturan Kontras Wajib
- **Dilarang** menempatkan teks kuning/emas di atas latar putih atau terang.
- Tombol kuning (`#FBBC30`) selalu menggunakan teks navy (`#003461`) dengan rasio kontras ~9.8:1 (WCAG AAA).
- Semua teks normal wajib memenuhi rasio kontras minimal **4.5:1** (WCAG AA) pada tema terang maupun tema gelap.
- Tanpa gradasi ungu, tanpa glassmorphism berlebihan, dan tanpa emoji sebagai ikon struktural.

---

## 3. Token Permukaan & Teks: Tema Terang vs Tema Gelap

Tema gelap berakar pada spektrum **midnight navy** milik Progressio (bukan hitam pekat atau ungu gelap), sehingga identitas brand tetap konsisten di kedua mode.

| Semantic Token | Tema Terang (Light) | Tema Gelap (Dark / `html.dark`) | Kegunaan |
|---|---|---|---|
| `--surface-page` | `#FFFFFF` | `#071525` | Latar utama dokumen & section bersih (Alur, FAQ) |
| `--surface-card` | `#FFFFFF` | `#0D2137` | Permukaan kartu utama (CAT, Paket, Pengajar, Modal) |
| `--surface-mist` | `#F3F6FA` | `#0B1B2E` | Permukaan sekunder & kartu langkah Alur Belajar |
| `--surface-ice` | `#EAF1F8` | `#0A1D32` | Band section Program & Biaya |
| `--surface-cream` | `#FFF9EE` | `#102338` | Band section Komposisi SKD & Pengajar/Testimoni |
| `--border-line` | `#D4E0EE` | `#1E3A57` | Garis pemisah & border kartu agar tetap terlihat di kedua mode |
| `--fg-heading` | `#003461` | `#F8FAFC` | Teks heading (`h1`–`h4`) |
| `--fg-ink` | `#0F2438` | `#E2E8F0` | Teks utama / daftar poin |
| `--fg-body` | `#334155` | `#CBD5E1` | Paragraf isi & jawaban FAQ |
| `--fg-muted` | `#52637A` | `#94A3B8` | Label kecil, peran pengajar, keterangan periode |

### Warna Status Interaksi (Simulasi CAT)
| State | Tema Terang | Tema Gelap |
|---|---|---|
| Benar (Correct) | Latar `#ECFDF5`, border `#15803D`, teks `#166534` | Latar `#063B27`, border `#22C55E`, teks `#86EFAC` |
| Salah (Wrong) | Latar `#FEF2F2`, border `#B91C1C`, teks `#991B1B` | Latar `#451219`, border `#F87171`, teks `#FCA5A5` |
| Terpilih (Pressed) | Latar `#EBF2FA`, border `#003461` | Latar `#143252`, border `#FBBC30` |

### Warna & Penanda Status Nomor Soal (Mesin Ujian CAT)
Keempat status nomor soal dibedakan tidak hanya lewat warna, tetapi juga pola tepi dan penanda visual agar aksesibel untuk buta warna maupun mode kontras tinggi:

| Status Nomor | Token | Tema Terang | Tema Gelap | Penanda Non-Warna |
|---|---|---|---|---|
| Belum dijawab | `--cat-num-empty-*` | Latar `#FFFFFF`, border `#C2D1E3`, teks `#334155` | Latar `#0D2137`, border `#274667`, teks `#CBD5E1` | Border solid tipis polos |
| Dijawab | `--cat-num-answered-*` | Latar `#15803D`, border `#166534`, teks `#FFFFFF` | Latar `#15803D`, border `#22C55E`, teks `#FFFFFF` | Blok hijau solid + huruf pilihan (A–E) di sudut kanan atas |
| Ragu-ragu | `--cat-num-doubt-*` | Latar `#FEF3C7`, border `#B45309`, teks `#78350F` | Latar `#3D2907`, border `#F4A93C`, teks `#FDE68A` | Border putus-putus (`dashed` 2px) + tanda `?` di sudut kanan atas |
| Sedang dibuka | `--cat-num-current-*` | Latar `#003461`, border `#003461`, teks `#FFFFFF`, ring `#F4A93C` | Latar `#FBBC30`, border `#FBBC30`, teks `#003461`, ring `#FFFFFF` | Ring luar tegas + bilah indikator bawah + `aria-current="step"` |

### Perlakuan Logo pada Latar Gelap / Navy
- Logo utama (`public/images/logo.png`) menggunakan teks navy gelap.
- Saat berada di atas latar navy atau header mode gelap, logo dibungkus wadah putih bersih (`bg-white rounded-lg px-2.5 py-1.5`) hingga versi logo putih (`logo-white.png`) tersedia.

---

## 4. Tipografi

Dimuat secara self-hosted melalui Bunny Fonts di `vite.config.js`:
- **Display / Judul (`--font-display`)**: `Poppins` (700) — geometris dan selaras dengan wordmark logo.
- **Isi / UI (`--font-sans`)**: `Plus Jakarta Sans` (400, 600, 700) — jernih untuk soal CAT, tabel paket, dan teks panjang.
- **Aturan**: Tanpa label eyebrow ALL-CAPS berjarak lebar; tanpa karakter em dash (`—`) pada teks UI; angka statistik/timer menggunakan `tabular-nums`.

---

## 5. Tata Letak, Ritme & Animasi

- **Lebar Konten**: Full-width responsif (`w-full px-5 sm:px-8 lg:px-12 xl:px-16`) dengan tepi kiri dan kanan sejajar di setiap section.
- **Hero**: Penuh satu layar (`min-h-[100svh]`) dengan header `fixed` yang menyatu di posisi atas dan berubah solid saat di-scroll.
- **Animasi**:
  - GSAP + ScrollTrigger untuk garis panah emas SVG di **Alur Belajar** dan pengisian bar proporsional **Komposisi SKD**.
  - Animasi geser searah pada carousel 4 slide di Hero.
  - Seluruh animasi menghormati `prefers-reduced-motion: reduce`, dan konten tetap tampil utuh tanpa JavaScript.
- **Tema Toggle**:
  - Preferensi disimpan di `localStorage` (`progressio_theme`: `'light'` | `'dark'`), dengan fallback awal mengikuti `prefers-color-scheme`.
  - Diterapkan sebelum render pertama di `<head>` agar bebas kedipan (*FOUC*).
