# PROGRESS.md — Progressio Edu Solutions

## 1. Ringkasan Project & Stack
Aplikasi web **Progressio Edu Solutions** untuk bimbingan belajar SKD (TWK, TIU, TKP) dan persiapan seleksi sekolah kedinasan. Landing page, Fase 1 (autentikasi lengkap + login Google + tampilan dua kolom), dan Fase 2 (pembayaran Paycraft VA/QRIS, katalog paket, webhook, hak akses, serta panel admin transaksi) sudah selesai di level kode dan test otomatis.

- **Stack**: PHP 8.3.30, Laravel 13.49.0, `laravel/socialite` ^5.33, Blade, MySQL (lokal/produksi), SQLite `:memory:` (PHPUnit 12.5.12), Tailwind CSS 4 (`@tailwindcss/vite` ^4.0.0), Vite 8 (`^8.0.0`), `laravel-vite-plugin` ^3.1 (Bunny Fonts: Poppins 700 & Plus Jakarta Sans 400/600/700), GSAP ^3.15.1, Node v22.22.0.

## 2. Status Saat Ini
- **Fase**: Fase 2 (Pembayaran Paycraft, Tugas 1–6 + QRIS SVG langsung, unduh kartu QRIS PNG, batalkan pembelian, dan sinkronisasi status aktif ke Paycraft) selesai dan sudah di-merge ke `main`.
- **Branch aktif**: `main` (branch `fitur/fase-2-pembayaran` sudah di-merge ke `main` dan dihapus).
- **Deploy & Uji**: Uji bayar QRIS nyata hingga status berubah `paid` dan akses paket terbuka otomatis sudah berhasil diverifikasi di lokal lewat sinkronisasi API backend. Uji webhook masuk langsung ke server produksi (dan konfirmasi nama HTTP header signature webhook) masih perlu diverifikasi setelah deploy.

## 3. Pekerjaan Selesai
- **Fase 1 Tugas 1–8** (`14bf49a`..`4e57426`, `c82c2ea`): konfigurasi, migration (`users`, `email_otps`, `operators`), Turnstile, register + OTP queue, login/logout/lupa password, single device, admin & operator, tautan landing page & dashboard peserta.
- **Login Google & Auth Dua Kolom** (`a02331b`, `4af1226`, `5ccefdd`, merge `1285bee`): `laravel/socialite`, lengkapi profil, `<x-auth.split-layout>`, `<x-auth.google-button>`, toggle password.
- **Fase 2 Tugas 1 — Paket dasar & database** (`dbffd91`): migration `tryout_packages`, `orders`, `payments`, `entitlements`, `webhook_logs`, `audit_logs`; model & relasi; admin CRUD paket (`PackageManagementController`, `<x-admin.nav>`, audit log).
- **Fase 2 Tugas 2 — Klien Paycraft** (`9a7f224`): `config/paycraft.php`, `.env.example`, `PaycraftClient` (Bearer token terpusat, timeout, tanpa auto-retry pembuatan pembayaran, sanitasi API key/secret), `PaycraftWebhookVerifier` (HMAC-SHA256 sesuai Paycraft, gagal aman jika header/secret belum dikonfigurasi), unit test `Http::fake()`.
- **Fase 2 Tugas 3 — Katalog & checkout** (`6e5bfe8`): `EntitlementService`, `CheckoutService` (cache `payment-methods` 10 menit, harga selalu dari DB, cegah order ganda dengan reuse order pending aktif, tolak pembelian jika akses aktif, paket gratis langsung memberi akses), `PackageCatalogController`, tampilan katalog & detail paket, tautan dari dashboard peserta.
- **Fase 2 Tugas 4 — Halaman pembayaran** (`7b5fef1`, `a346cac`, `a8d4208`, `f80fc41`, `b7fedbc`, `eab5822`): `OrderController`, halaman pembayaran VA (tombol salin nomor VA, rincian biaya, batas bayar) dan QRIS (kode QR SVG langsung dari `qris_data` via `App\Support\QrCodeSvg` + tombol unduh kartu QRIS PNG lengkap dengan keterangan pembayaran), tombol batalkan pembelian (`POST /transaksi/{order}/batal`), polling status & tombol **Periksa Status Sekarang** dengan sinkronisasi backend ke Paycraft (`GET /api/v1/payments/va|qris/:ref`), serta riwayat transaksi peserta dengan pembatasan kepemilikan (403).
- **Fase 2 Tugas 5 — Webhook & hak akses** (`78f6a2d`): `POST /webhooks/paycraft/va` dan `/qris` bebas CSRF (`bootstrap/app.php`), simpan payload mentah dulu ke `webhook_logs`, verifikasi signature + cek ulang ke API Paycraft (`GET /payments/va/:ref` dan `/qris/:ref`), transaksi DB dengan `lockForUpdate` + `entitlements.order_id` unik (idempoten), status `needs_review` saat gagal verifikasi/nominal beda/endpoint QRIS tidak tersedia, dukungan pembayaran terlambat.
- **Fase 2 Tugas 6 — Kedaluwarsa & admin transaksi** (`f205fb3`): command terjadwal `orders:expire-pending` (tiap 5 menit di `routes/console.php`, cek ulang status ke Paycraft sebelum menandai kedaluwarsa), `TransactionManagementController` (daftar & filter transaksi, detail webhook & audit log, setujui `needs_review`, beri & cabut akses manual tercatat di `audit_logs`).

## 4. Hasil Test & Uji Manual
- **Test otomatis** (`php artisan test`): **79 lulus, 0 gagal (525 assertions)** via SQLite `:memory:` (mencakup seluruh Fase 1, login Google, dan Fase 2 Tugas 1–6).
- **Asset build** (`npm.cmd run build`): berhasil.
- **Migration lokal** (`php artisan migrate`): 6 tabel baru Fase 2 berhasil dijalankan di MySQL lokal.
- **Uji manual**:
  - Checkout QRIS, tampil QRIS langsung di halaman transaksi, unduh kartu QRIS PNG, batalkan order, bayar QRIS nyata, dan konfirmasi otomatis menjadi `Lunas` + buka akses paket: **sudah berhasil diverifikasi di lokal**.
  - Uji webhook masuk dari Paycraft ke server publik HTTPS & verifikasi nama HTTP header signature webhook: **menunggu deploy server**.
  - Uji manual Fase 1 (Google OAuth live, OTP Gmail via Supervisor, cek visual browser 360px/768px/1440px terang & gelap): **belum diverifikasi**.

## 5. Peta Singkat Aplikasi
- **Route peserta** (`auth`, `single.device`, `profile.complete`): `/dashboard`, `/paket`, `/paket/{package:slug}`, `POST /paket/{package:slug}/checkout`, `/transaksi`, `/transaksi/{order}`, `GET /transaksi/{order}/status`.
- **Route webhook** (bebas CSRF): `POST /webhooks/paycraft/va`, `POST /webhooks/paycraft/qris`.
- **Route admin** (`/{ADMIN_PATH}`, middleware `admin`): `/operators*`, `/packages*`, `/transactions`, `/transactions/{order}`, `POST /transactions/{order}/approve-review`, `POST /entitlements/grant`, `PATCH /entitlements/{entitlement}/revoke`.
- **Command terjadwal** (`routes/console.php`): `orders:expire-pending` setiap 5 menit (`withoutOverlapping`).
- **Tabel**: `users`, `email_otps`, `operators`, `tryout_packages`, `orders`, `payments`, `entitlements`, `webhook_logs`, `audit_logs`, `sessions`, `jobs`, `failed_jobs`, `cache`.

## 6. Keputusan Teknis & Bagian Terisolasi (Menunggu Konfirmasi Paycraft)
- **Nama HTTP header signature webhook**: belum disebutkan eksplisit oleh Paycraft; diisolasi di `config('paycraft.webhook_signature_header')` (`PAYCRAFT_WEBHOOK_SIGNATURE_HEADER`) dan `PaycraftWebhookVerifier`. Jika kosong, verifikasi gagal aman (`401`, akses tidak dibuka).
- **Amplop JSON respons API Paycraft**: dinormalisasi terpusat di `PaycraftClient::normalizePaymentResponse()` (mendukung root-level maupun `data.*`). Jika field wajib (`ref`, nominal) tidak cocok saat verifikasi ulang, order ditandai `needs_review` tanpa membuka akses.
- **Biaya admin & status lunas**: biaya admin ditanggung pembeli (`grand_total`), status lunas dapat diatur di `PAYCRAFT_PAID_STATUSES` (default `paid,completed`), paket harga `0` langsung membuka akses tanpa order.

## 7. Variabel `.env` yang Dibutuhkan (Nama Saja)
- Aplikasi & DB: `APP_ENV`, `APP_DEBUG`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER`, `QUEUE_CONNECTION`.
- Auth & Keamanan: `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `ADMIN_PATH`, `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`, `OPERATOR_PATH`.
- Email: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
- Paycraft: `PAYCRAFT_BASE_URL`, `PAYCRAFT_API_KEY`, `PAYCRAFT_WEBHOOK_SECRET`, `PAYCRAFT_WEBHOOK_SIGNATURE_HEADER`, `PAYCRAFT_PAID_STATUSES`, `PAYCRAFT_ENABLED_METHODS` (default `qris`).

## 8. Bug, Utang Teknis & Belum Dikerjakan
- Konfirmasi nama HTTP header signature webhook Paycraft & uji end-to-end di sandbox (termasuk contoh payload webhook VA nyata dan respons `GET /api/v1/payments/qris/:ref`).
- Pengiriman email OTP Gmail di server produksi dan cek visual responsif terang/gelap di browser nyata.
- Data placeholder `[ISI: ...]` di `config/landing.php` belum diisi.
- Di luar Fase 2: bank soal (Fase 3), mesin ujian CAT (Fase 4), report (Fase 5), bundling/Try Out Akbar (Fase 6), video/grup/kelas offline (Fase 7).

## 9. Langkah Berikutnya
- Uji webhook Paycraft di server HTTPS setelah deploy & isi `PAYCRAFT_WEBHOOK_SIGNATURE_HEADER` sesuai header nyata dari Paycraft.
- Lanjut ke **Fase 3 — Bank Soal dan Paket**.

## 10. Aturan Kerja
- Baca `DESIGN.md` sebelum membuat/mengubah UI (semantic token, terang/gelap, mobile-first, tanpa em dash/emoji).
- Satu branch per fase, commit lokal per tugas setelah semua test lulus.
- Jangan push, merge, ganti branch, atau ubah riwayat git tanpa izin.
- Jangan sentuh server/database produksi, jangan tambah package tanpa izin, jangan commit `.env`, secret, atau dokumentasi Paycraft.
