# PROGRESS.md — Progressio Edu Solutions

## 1. Ringkasan Project & Stack
Aplikasi web **Progressio Edu Solutions** untuk bimbingan belajar SKD (TWK, TIU, TKP) dan persiapan seleksi sekolah kedinasan. Landing page, Fase 1 (autentikasi lengkap + login Google + tampilan dua kolom), Fase 2 (pembayaran Paycraft VA/QRIS, katalog paket, webhook, hak akses, serta panel admin transaksi), dan Fase 3 (bank soal, editor operator dengan Quill + KaTeX + sanitasi HTML + media privat, penyusunan paket 110 soal oleh admin, dan import Excel) sudah selesai di level kode dan test otomatis.

- **Stack**: PHP 8.3.30, Laravel 13.49.0, `laravel/socialite` ^5.33, `symfony/html-sanitizer` ^7.4, `phpoffice/phpspreadsheet` ^5.14, Blade, MySQL (lokal/produksi), SQLite `:memory:` (PHPUnit 12.5.12), Tailwind CSS 4 (`@tailwindcss/vite` ^4.0.0), Vite 8 (`^8.0.0`), `laravel-vite-plugin` ^3.1 (Bunny Fonts: Poppins 700 & Plus Jakarta Sans 400/600/700), GSAP ^3.15.1, Quill, KaTeX, MathLive, Node v22.22.0.

## 2. Status Saat Ini
- **Fase**: Fase 3 (Bank Soal dan Paket Try Out, Tugas 1–4 + editor rumus visual MathLive, perbaikan mode TKP tanpa radio kunci, dan seeder 110 soal contoh khusus lokal) selesai dan sudah di-merge ke `main`.
- **Branch aktif**: `main` (branch `fitur/fase-3-bank-soal` sudah di-merge ke `main` dan dihapus).
- **Deploy & Uji**: Uji otomatis Fase 1–3 seluruhnya lulus (99 test, 670 assertions). Uji manual lokal Fase 3 (editor soal + MathLive + mode TKP + susun paket + import Excel) sudah diverifikasi awal; uji webhook Paycraft produksi masih menunggu deploy.

## 3. Pekerjaan Selesai
- **Fase 1 Tugas 1–8** (`14bf49a`..`4e57426`, `c82c2ea`): konfigurasi, migration (`users`, `email_otps`, `operators`), Turnstile, register + OTP queue, login/logout/lupa password, single device, admin & operator, tautan landing page & dashboard peserta.
- **Login Google & Auth Dua Kolom** (`a02331b`, `4af1226`, `5ccefdd`, merge `1285bee`): `laravel/socialite`, lengkapi profil, `<x-auth.split-layout>`, `<x-auth.google-button>`, toggle password.
- **Fase 2 Tugas 1–6** (`dbffd91`..`f205fb3`, merge `b76fe31`, fix `2263ec4`, `cdaf83c`): katalog paket, klien Paycraft, checkout QRIS/VA, halaman pembayaran QRIS SVG + unduh kartu PNG + batalkan pembelian + sinkronisasi status aktif, webhook idempoten, kedaluwarsa otomatis, dan panel admin transaksi/akses.
- **Fase 3 Tugas 1 — Database Bank Soal** (`8cfe1fa`): migration `sub_materials`, `questions`, `question_options`, `package_question`, dan kolom `passing_twk`, `passing_tiu`, `passing_tkp` di `tryout_packages` (default CPNS 65/80/166, Kedinasan 65/80/156); model & relasi (`SubMaterial`, `Question`, `QuestionOption`, `TryoutPackage`); `SubMaterialSeeder` idempoten (5 TWK, 3 TIU, 6 TKP).
- **Fase 3 Tugas 2 — Editor Soal Operator** (`70e2877`, `9c742a6`, `b19a357`): `QuestionHtmlSanitizer` (`symfony/html-sanitizer`), `QuestionMediaService` (disk privat `local`, nama UUID, validasi `jpg/png/webp` max 2 MB), `QuestionMediaController` (`GET /media/soal/{question}/{slot}` dengan verifikasi hak akses admin/operator/peserta ber-entitlement aktif), `QuestionService` & `QuestionController` (daftar soal dengan pencarian, filter subtes/sub materi/status, paginasi; editor Quill + modal rumus visual MathLive ala MS Word Equation + render KaTeX; draft boleh belum lengkap, `ready` wajib lengkap dengan 1 kunci TWK/TIU atau poin TKP 1–5 unik dengan radio kunci disembunyikan otomatis saat TKP; pratinjau peserta tema terang/gelap; proteksi soal terpakai tidak bisa dihapus & soal paket terbit tidak bisa diubah/diarsipkan).
- **Fase 3 Tugas 3 — Susun Paket Admin** (`ac247bd`): `PackageCompositionService`, `PackageQuestionController`, halaman susun paket per subtes dengan filter sub materi, penghitung 30/35/45, pengaturan urutan (TWK 1–30, TIU 31–65, TKP 66–110), validasi terbit hanya jika tepat 30/35/45 & semua `ready`, penguncian paket terbit hingga dikembalikan ke draft (tanpa menghilangkan akses peserta), input ambang batas per paket, dan pelaporan paket terbit Fase 2 yang belum lengkap tanpa mengubahnya otomatis.
- **Fase 3 Tugas 4 — Import Excel** (`ed64464`): `QuestionExcelImportService` (`phpoffice/phpspreadsheet`), `QuestionImportController`, unduh template `.xlsx` (sheet `Soal` + contoh & sheet `Panduan` daftar sub materi valid), unggah pratinjau dengan pesan error per nomor baris Excel, dan konfirmasi import baris valid semuanya berstatus `draft`.
- **Seeder 110 Soal Contoh Khusus Lokal**: `LocalSampleQuestionsSeeder` (hanya jalan di `APP_ENV=local`, idempoten, membuat 30 TWK + 35 TIU + 45 TKP `ready` beserta 1 paket terbit contoh `try-out-skd-contoh-lokal` untuk uji Fase 4).

## 4. Hasil Test & Uji Manual
- **Test otomatis** (`php artisan test`): **99 lulus, 0 gagal (670 assertions)** via SQLite `:memory:` (mencakup seluruh Fase 1, login Google, Fase 2, dan Fase 3 Tugas 1–4 + seeder lokal).
- **Asset build** (`npm.cmd run build`): berhasil (termasuk bundle `question-editor.css`, `question-editor.js`, dan font KaTeX self-hosted).
- **Migration & Seeder lokal**: 5 migration Fase 3, `SubMaterialSeeder` (14 sub materi), dan `LocalSampleQuestionsSeeder` (110 soal contoh + paket `try-out-skd-contoh-lokal`) berhasil dijalankan di MySQL lokal.
- **Catatan paket Fase 2 lokal**: paket `Try Out Coba 1` (`try-out-coba-1`, ID 1, `published`) tidak diubah otomatis dan dilaporkan pada banner peringatan di panel admin paket.
- **Uji manual**:
  - Fase 2 lokal (checkout QRIS, QRIS SVG, unduh PNG, batal, bayar nyata -> Lunas + akses terbuka): **sudah diverifikasi di lokal**.
  - Fase 3 lokal (editor Quill + KaTeX, upload gambar privat, pratinjau terang/gelap, susun paket 110 soal, import Excel): **siap diuji manual di browser**.
  - Webhook Paycraft produksi, OTP Gmail produksi, dan cek visual responsif: **menunggu deploy/uji browser**.

## 5. Peta Singkat Aplikasi
- **Route peserta** (`auth`, `single.device`, `profile.complete`): `/dashboard`, `/paket`, `/paket/{package:slug}`, `POST /paket/{package:slug}/checkout`, `/transaksi`, `/transaksi/{order}`, `GET /transaksi/{order}/status`, `POST /transaksi/{order}/batal`.
- **Route media privat**: `GET /media/soal/{question}/{slot}` (`body`, `explanation`, `option-A`..`option-E`) dengan verifikasi guard admin/operator aktif/peserta ber-entitlement aktif.
- **Route operator** (`/{OPERATOR_PATH}`, middleware `operator.active`): `/`, `/soal`, `/soal/tambah`, `POST /soal`, `/soal/{question}/ubah`, `PUT /soal/{question}`, `/soal/{question}/pratinjau`, `PATCH /soal/{question}/arsipkan`, `DELETE /soal/{question}`, `/soal/import`, `/soal/import/template`, `POST /soal/import/preview`, `POST /soal/import/confirm`, `POST /soal/import/cancel`.
- **Route admin** (`/{ADMIN_PATH}`, middleware `admin`): `/operators*`, `/packages*`, `/packages/{package}/questions*`, `POST /packages/{package}/publish`, `POST /packages/{package}/unpublish`, `/transactions*`, `/entitlements*`.
- **Route webhook** (bebas CSRF): `POST /webhooks/paycraft/va`, `POST /webhooks/paycraft/qris`.
- **Command terjadwal** (`routes/console.php`): `orders:expire-pending` setiap 5 menit (`withoutOverlapping`).
- **Tabel**: `users`, `email_otps`, `operators`, `tryout_packages`, `orders`, `payments`, `entitlements`, `webhook_logs`, `audit_logs`, `sub_materials`, `questions`, `question_options`, `package_question`, `sessions`, `jobs`, `failed_jobs`, `cache`.

## 6. Keputusan Teknis & Bagian Terisolasi
- **Paycraft**: nama HTTP header signature webhook diisolasi di `config('paycraft.webhook_signature_header')` & `PaycraftWebhookVerifier`; normalisasi respons JSON di `PaycraftClient::normalizePaymentResponse()`.
- **Media Soal Privat**: gambar soal/opsi/pembahasan disimpan di disk `local` (`storage/app/private/question-media/...`) dengan nama UUID acak dan hanya disajikan lewat `QuestionMediaController` setelah verifikasi izin.
- **Kompatibilitas Paket Fase 2**: paket terbit lama yang belum memiliki 110 soal tidak diturunkan otomatis ke draft agar akses peserta tidak hilang, melainkan dilaporkan di banner peringatan admin paket.

## 7. Variabel `.env` yang Dibutuhkan (Nama Saja)
- Aplikasi & DB: `APP_ENV`, `APP_DEBUG`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER`, `QUEUE_CONNECTION`.
- Auth & Keamanan: `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `ADMIN_PATH`, `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`, `OPERATOR_PATH`.
- Email: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
- Paycraft: `PAYCRAFT_BASE_URL`, `PAYCRAFT_API_KEY`, `PAYCRAFT_WEBHOOK_SECRET`, `PAYCRAFT_WEBHOOK_SIGNATURE_HEADER`, `PAYCRAFT_PAID_STATUSES`, `PAYCRAFT_ENABLED_METHODS` (default `qris`).

## 8. Bug, Utang Teknis & Belum Dikerjakan
- Konfirmasi nama HTTP header signature webhook Paycraft & uji end-to-end di sandbox/produksi.
- Pengiriman email OTP Gmail di server produksi dan cek visual responsif terang/gelap di browser nyata.
- Data placeholder `[ISI: ...]` di `config/landing.php` belum diisi.
- Di luar Fase 3: mesin ujian CAT (Fase 4), report & statistik waktu (Fase 5), bundling & Try Out Akbar (Fase 6), video/grup/kelas offline (Fase 7).

## 9. Langkah Berikutnya
- Lanjut ke **Fase 4 — Mesin Ujian CAT, Penilaian, Pembahasan, dan Riwayat**.
- Uji webhook Paycraft di server HTTPS setelah deploy & isi `PAYCRAFT_WEBHOOK_SIGNATURE_HEADER` sesuai header nyata dari Paycraft.

## 10. Aturan Kerja
- Baca `DESIGN.md` sebelum membuat/mengubah UI (semantic token, terang/gelap, mobile-first, tanpa em dash/emoji).
- Satu branch per fase, commit lokal per tugas setelah semua test lulus.
- Jangan push, merge, ganti branch, atau ubah riwayat git tanpa izin.
- Jangan sentuh server/database produksi, jangan tambah package tanpa izin, jangan commit `.env`, secret, atau dokumentasi Paycraft.
