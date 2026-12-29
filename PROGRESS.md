# PROGRESS.md — Progressio Edu Solutions

## 1. Ringkasan Project & Stack
Aplikasi web **Progressio Edu Solutions** untuk bimbingan belajar SKD (TWK, TIU, TKP) dan persiapan seleksi sekolah kedinasan. Landing page sudah tersedia; Fase 1 membangun sistem autentikasi lengkap (peserta, admin, operator soal) termasuk login Google peserta dan tampilan auth dua kolom sebelum masuk ke Fase 2 (pembayaran).

- **Stack**: PHP 8.3.30, Laravel 13.49.0, `laravel/socialite` ^5.33, Blade, MySQL (lokal/produksi), SQLite `:memory:` (PHPUnit 12.5.12), Tailwind CSS 4 (`@tailwindcss/vite` ^4.0.0), Vite 8 (`^8.0.0`), `laravel-vite-plugin` ^3.1 (Bunny Fonts: Poppins 700 & Plus Jakarta Sans 400/600/700), GSAP ^3.15.1, Node v22.22.0.

## 2. Status Saat Ini
- **Fase**: Fase 1 (Autentikasi) + tambahan Login Google & pembaruan tampilan login/register/lengkapi profil selesai di level kode dan test otomatis.
- **Branch aktif**: `fitur/login-google` (dibuat dari `fitur/fase-1-auth`, commit terakhir kode: `4af1226`).
- **Merge ke `main`**: `fitur/fase-1-auth` (hingga `4e57426`) sudah di-merge ke `main` pada `cc7e500`; `fitur/login-google` **belum di-merge ke `main`**.
- **Deploy**: Fase 1 awal sudah masuk tahap deploy di aaPanel (Nginx URL rewrite beres). Perubahan `fitur/login-google` **belum di-deploy**; pengiriman email OTP Gmail + Supervisor queue worker di server **belum diverifikasi**.

## 3. Pekerjaan Selesai
- **Fase 1 Tugas 1–8** (`14bf49a`..`4e57426`, `c82c2ea`): konfigurasi, migration (`users`, `email_otps`, `operators`), Turnstile, register + OTP queue, login/logout/lupa password, single device, admin & operator, tautan landing page & dashboard peserta, serta dokumentasi `PROGRESS.md` & `AGENTS.md`.
- **Login Google Peserta — Bagian A** (`a02331b`): `laravel/socialite`, `.env.example` & `config/services.php` (`google`), migration `add_google_id_and_nullable_fields_to_users_table` (`google_id` unik nullable; `phone`, `gender`, `birth_date`, `password` nullable), `User::hasCompletedProfile()`, `GoogleAuthController`, `CompleteProfileController`, middleware `profile.complete` (`EnsureProfileComplete`), guard null-password di `LoginController`, `tests/Feature/Auth/GoogleAuthTest.php`.
- **Tampilan Auth Dua Kolom — Bagian B** (`4af1226`): `<x-auth.split-layout>` (latar navy, motif panah emas + 3 batang progres SVG, logo wadah putih, tagline, ringkas di HP), `<x-auth.google-button>` (putih sesuai pedoman brand Google), tombol tampilkan/sembunyikan password di `<x-auth.input>` + `initPasswordToggles()` di `resources/js/app.js`, pembaruan `auth/login.blade.php`, `auth/register.blade.php`, `auth/complete-profile.blade.php`.

## 4. Hasil Test & Uji Manual
- **Test otomatis** (`php artisan test`): **46 lulus, 0 gagal (313 assertions)** via SQLite `:memory:`.
- **Asset build** (`npm.cmd run build`): berhasil.
- **Migration lokal** (`php artisan migrate`): berhasil di MySQL lokal.
- **Uji manual**:
  - Akses `/login` Fase 1 di aaPanel setelah perbaikan Nginx rewrite: sudah berhasil.
  - Login Google nyata dengan Google Cloud OAuth credentials, lengkapi profil, single-device, lupa password pada akun tanpa password, pengiriman OTP Gmail via Supervisor, dan cek visual 360px/768px/1440px terang/gelap di browser: **belum diverifikasi**.

## 5. Peta Singkat Aplikasi
- **Route utama** (`routes/web.php`, 30 route):
  - Publik/guest: `/`, `/register`, `/verifikasi-otp`, `/verifikasi-otp/kirim-ulang`, `/login`, `/auth/google`, `/auth/google/callback`, `/lupa-password`, `/reset-password`.
  - Peserta (`auth`, `single.device`): `/lengkapi-profil` (`GET`/`POST`), `/dashboard` (ditambah middleware `profile.complete`); logout: `POST /logout`.
  - Admin (`/{ADMIN_PATH}`): `/login`, `/logout`, `/`, `/operators`, `/operators/{operator}/toggle-active`, `/operators/{operator}/reset-password`.
  - Operator (`/{OPERATOR_PATH}`): `/login`, `/logout`, `/` (dashboard operator).
- **Guard**: `web` (`User`), `operator` (`Operator`). Admin tanpa tabel/guard (session `admin_authenticated`).
- **Middleware** (`bootstrap/app.php`): `single.device`, `profile.complete`, `admin`, `operator.active`.
- **Tabel**: `users` (`google_id`, `phone`, `gender`, `birth_date`, `password` nullable, `active_session_token`), `email_otps`, `operators`, `sessions`, `jobs`, `failed_jobs`, `cache`.
- **Komponen Blade**: `<x-turnstile />`, `<x-auth.split-layout>`, `<x-auth.google-button>`, `<x-auth.layout>`, `<x-auth.card>`, `<x-auth.input>`, `<x-auth.select>`, `<x-auth.button>`, `<x-auth.alert>`, dan `components/landing/*`.

## 6. Keputusan Teknis & Penyimpangan
- `phone`, `gender`, dan `birth_date` dijadikan nullable agar akun Google baru dapat langsung dibuat, login dengan `single.device` aktif, lalu diarahkan ke `/lengkapi-profil` oleh middleware `profile.complete` sebelum bisa mengakses `/dashboard`.
- Akun Google tanpa password tidak crash saat percobaan login email/password dan bisa membuat password lewat alur Lupa Password.
- `PRD.md` tidak ditemukan di root repositori sehingga tidak diperbarui.
- Semantic token status (`--status-success-*`, `--status-error-*`) di `resources/css/app.css` dipakai agar Blade bebas hex langsung (kecuali warna resmi logo G Google di `<x-auth.google-button>`).

## 7. Variabel `.env` yang Dibutuhkan (Nama Saja)
- Aplikasi & DB: `APP_ENV`, `APP_DEBUG`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER`, `QUEUE_CONNECTION`.
- Auth & Keamanan: `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `ADMIN_PATH`, `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`, `OPERATOR_PATH`.
- Email: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.

## 8. Bug, Utang Teknis & Belum Dikerjakan
- Pengiriman email OTP Gmail di server produksi masih perlu verifikasi (`MAIL_PASSWORD` tanpa spasi, `config:cache`, Supervisor `queue:work`).
- Cek visual responsif 360px/768px/1440px (terang & gelap) di browser nyata belum dilakukan.
- Data placeholder `[ISI: ...]` di `config/landing.php` belum diisi.
- `PRD.md` belum ada di repo.
- Di luar Fase 1: pembayaran, bank soal, dan tryout CAT.

## 9. Langkah Berikutnya
- **Fase 2 — Payment Gateway Paycraft**.
- Masih menunggu konfirmasi: format autentikasi API, isi payload dan verifikasi tanda tangan (signature) webhook, alur cek status QRIS, serta URL produksi.

## 10. Aturan Kerja
- Baca `DESIGN.md` sebelum membuat/mengubah UI (semantic token, terang/gelap, mobile-first, tanpa em dash/emoji).
- Satu branch per fase, commit lokal per tugas setelah semua test lulus.
- Jangan push, merge, ganti branch, atau ubah riwayat git tanpa izin.
- Jangan sentuh server/database produksi, jangan tambah package tanpa izin, jangan commit `.env`, secret, atau path rahasia.
