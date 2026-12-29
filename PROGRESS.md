# PROGRESS.md — Progressio Edu Solutions

## 1. Ringkasan Project & Stack
Aplikasi web **Progressio Edu Solutions** untuk bimbingan belajar SKD (TWK, TIU, TKP) dan persiapan seleksi sekolah kedinasan. Landing page sudah tersedia; Fase 1 membangun sistem autentikasi lengkap (peserta, admin, operator soal) sebelum masuk ke modul pembayaran dan tryout.

- **Stack**: PHP 8.3.30, Laravel 13.49.0, Blade, MySQL (lokal/produksi), SQLite `:memory:` (PHPUnit 12.5.12), Tailwind CSS 4 (`@tailwindcss/vite` ^4.0.0), Vite 8 (`^8.0.0`), `laravel-vite-plugin` ^3.1 (Bunny Fonts: Poppins 700 & Plus Jakarta Sans 400/600/700), GSAP ^3.15.1, Node v22.22.0.

## 2. Status Saat Ini
- **Fase**: Fase 1 (Autentikasi) selesai di level kode dan test otomatis.
- **Branch aktif**: `fitur/fase-1-auth` (commit terakhir: `4e57426`).
- **Merge ke `main`**: Sudah di-merge ke `main` pada `cc7e500` (`Merge branch 'fitur/fase-1-auth'`).
- **Deploy**: Tahap deploy awal ke server aaPanel sedang berlangsung (Nginx URL rewrite sudah diperbaiki sehingga `/login` dapat diakses). Pengiriman email OTP produksi via Gmail + Supervisor queue worker **belum diverifikasi**.

## 3. Pekerjaan Selesai di Fase 1
- **Tugas 1 — Konfigurasi** (`14bf49a`): `.env.example`, `config/progressio.php`, `tests/Feature/ProgressioConfigTest.php`.
- **Tugas 2 — Database** (`0b93238`): 3 migration baru (`add_progressio_fields_to_users_table`, `create_email_otps_table`, `create_operators_table`), model & factory (`User`, `EmailOtp`, `Operator`), `tests/Feature/DatabaseSchemaTest.php`.
- **Tugas 3 — Turnstile** (`31ad7d4`): `app/Rules/Turnstile.php`, `resources/views/components/turnstile.blade.php`, semantic status token di `resources/css/app.css`, `tests/Feature/TurnstileTest.php`.
- **Tugas 4 — Register & OTP** (`74a441f`): `PhoneNormalizer`, `OtpService`, `OtpMail`, `resources/views/emails/otp.blade.php`, `RegisterRequest`, `RegisterController`, `EmailOtpVerificationController`, komponen UI auth (`resources/views/components/auth/*`), `auth/register.blade.php`, `auth/verify-otp.blade.php`, `tests/Feature/Auth/RegisterAndOtpTest.php`.
- **Tugas 5 — Login, Logout, Lupa Password** (`9d0a014`): `LoginRequest`, `LoginController`, `ForgotPasswordController`, `auth/login.blade.php`, `auth/forgot-password.blade.php`, `auth/reset-password.blade.php`, `tests/Feature/Auth/LoginAndPasswordResetTest.php`.
- **Tugas 6 — Satu Akun Satu Device** (`96adb9b`): `EnsureSingleDevice` (alias `single.device` di `bootstrap/app.php`), pembuatan/rotasi `active_session_token` saat login dan reset password, `tests/Feature/Auth/SingleDeviceTest.php`.
- **Tugas 7 — Admin & Operator Soal** (`541720e`): guard & provider `operator` di `config/auth.php`, middleware `admin` & `operator.active`, `AdminAuthController`, `OperatorManagementController`, `OperatorAuthController`, `OperatorDashboardController`, view `admin/*` & `operator/*`, `tests/Feature/Auth/AdminAndOperatorTest.php`.
- **Tugas 8 — Landing Page & Dashboard** (`4e57426`): hapus `#portal-modal`, arahkan tombol Masuk/Daftar di `navbar.blade.php` dan `hero.blade.php` ke `/login` & `/register`, `DashboardController`, `resources/views/dashboard.blade.php`, `tests/Feature/Auth/LandingAndDashboardTest.php`.

## 4. Hasil Test & Uji Manual
- **Test otomatis** (`php artisan test`): **37 lulus, 0 gagal (220 assertions)**.
- **Asset build** (`npm.cmd run build`): berhasil.
- **Migration lokal** (`php artisan migrate:fresh`): berhasil di MySQL lokal.
- **Uji manual**:
  - Akses `/login` di server aaPanel setelah perbaikan Nginx rewrite: sudah berhasil dibuka.
  - Register + OTP masuk ke inbox Gmail via queue worker/Supervisor: **belum diverifikasi**.
  - Single-device di 2 perangkat, lupa password, login admin, manajemen & penonaktifan operator: **belum diverifikasi** secara manual.
  - Inspeksi visual responsif 360px / 768px / 1440px (mode terang & gelap) di browser: **belum diverifikasi**.

## 5. Peta Singkat Aplikasi
- **Route utama** (`routes/web.php`, total 26 route):
  - Publik/guest: `/`, `/register`, `/verifikasi-otp`, `/verifikasi-otp/kirim-ulang`, `/login`, `/lupa-password`, `/reset-password`.
  - Peserta (`auth`, `single.device`): `/dashboard`; logout: `POST /logout`.
  - Admin (`/{ADMIN_PATH}`): `/login`, `/logout`, `/`, `/operators`, `/operators/{operator}/toggle-active`, `/operators/{operator}/reset-password`.
  - Operator (`/{OPERATOR_PATH}`): `/login`, `/logout`, `/` (dashboard operator).
- **Guard**: `web` (model `User`), `operator` (model `Operator`). Admin tanpa tabel/guard, memakai session `admin_authenticated`.
- **Middleware** (`bootstrap/app.php`): `single.device` (`EnsureSingleDevice`), `admin` (`EnsureAdminAuthenticated`), `operator.active` (`EnsureOperatorActive`).
- **Tabel**: `users` (ditambah `phone`, `gender`, `birth_date`, `active_session_token`), `email_otps` (unik `user_id` + `purpose`), `operators`, serta tabel bawaan `sessions`, `jobs`, `failed_jobs`, `cache`.
- **Komponen Blade**: `<x-turnstile />`, `<x-auth.layout>`, `<x-auth.card>`, `<x-auth.input>`, `<x-auth.select>`, `<x-auth.button>`, `<x-auth.alert>`, dan `components/landing/*`.

## 6. Keputusan Teknis & Penyimpangan
- **Semantic token status**: menambah `--status-success-*` dan `--status-error-*` di `resources/css/app.css` sesuai warna Benar/Salah di `DESIGN.md` agar Blade tidak mengandung hex langsung.
- **Tombol Hero**: tombol "Masuk untuk melihat" di `hero.blade.php` ikut diubah dari trigger `#portal-modal` menjadi tautan `/login` agar tidak menjadi tombol mati.
- **Pasca-verifikasi OTP**: peserta tidak otomatis login setelah OTP benar, melainkan diarahkan ke `/login` agar seluruh pembuatan `active_session_token` lewat satu jalur login.
- **Operator dinonaktifkan**: `EnsureOperatorActive` memanggil `$operator->fresh()` agar akun yang dinonaktifkan langsung terblokir pada request berikutnya.
- **Laravel Boost**: tidak diinstall walau tercantum di template awal `AGENTS.md` karena aturan tidak menambah package tanpa izin.

## 7. Variabel `.env` yang Dibutuhkan (Nama Saja)
- Aplikasi & DB: `APP_ENV`, `APP_DEBUG`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER`, `QUEUE_CONNECTION`.
- Auth & Keamanan: `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `ADMIN_PATH`, `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`, `OPERATOR_PATH`.
- Email: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.

## 8. Bug, Utang Teknis & Belum Dikerjakan
- Pengiriman email OTP ke Gmail di server produksi masih perlu verifikasi (`MAIL_PASSWORD` tanpa spasi, `config:cache`, dan Supervisor `php artisan queue:work` aktif untuk `QUEUE_CONNECTION=database`).
- Cek tampilan responsif 360px/768px/1440px (terang & gelap) di browser nyata belum dilakukan.
- Data placeholder `[ISI: ...]` di `config/landing.php` belum diisi oleh pemilik brand.
- Di luar Fase 1: pembayaran, bank soal, dan tryout CAT.

## 9. Langkah Berikutnya
- **Fase 2 — Payment Gateway Paycraft**.
- Masih menunggu konfirmasi detail teknis: format autentikasi API, isi payload dan verifikasi tanda tangan (signature) webhook, alur cek status QRIS, serta URL produksi.

## 10. Aturan Kerja
- Baca `DESIGN.md` sebelum membuat/mengubah UI (gunakan semantic token, dukung terang/gelap, mobile-first, tanpa em dash dan tanpa emoji sebagai ikon).
- Gunakan satu branch per fase dan satu commit lokal per tugas setelah seluruh test lulus.
- Jangan push, merge, ganti branch, atau mengubah riwayat git tanpa izin.
- Jangan sentuh server/database produksi, jangan tambah package tanpa izin, dan jangan pernah commit `.env`, secret, atau path rahasia.
