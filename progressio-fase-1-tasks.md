# Progressio Edu — Tugas Fase 1 (Autentikasi)

Cakupan: register + OTP email + Turnstile, login/logout, lupa password, satu akun satu device,
login admin dan operator soal, tautan Masuk/Daftar di landing page.
Di luar cakupan: pembayaran, bank soal, try out.

Asumsi: Laravel 11 atau lebih baru, MySQL, Blade. Cek versi dengan `php artisan --version`.

## Aturan untuk agen
- Kerjakan satu tugas per sesi, berurutan. Jalankan test, lalu commit sebelum lanjut.
- Jangan mengubah desain landing page selain yang disebut di Tugas 8.
- Jangan memanggil `env()` di luar folder `config/`.
- Jangan pernah mencatat password, OTP, atau secret ke log. Jangan commit `.env`.

## Tugas 1 — Konfigurasi
- [x] Tambahkan ke `.env.example` (isi asli hanya di `.env`):

```dotenv
TURNSTILE_SITE_KEY=1x00000000000000000000AA
TURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA
ADMIN_PATH=ganti-dengan-path-acak
ADMIN_USERNAME=
ADMIN_PASSWORD_HASH=''
OPERATOR_PATH=ganti-dengan-path-acak-lain
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="Progressio Edu"
```

Key Turnstile di atas adalah key uji (selalu lolos); ganti di produksi.
Hash bcrypt wajib diapit kutip tunggal karena mengandung `$`.

- [x] Buat `config/progressio.php` untuk semua variabel Turnstile, admin, dan operator.

Selesai jika: `php artisan config:cache` jalan dan `config('progressio.admin.username')` terbaca.

## Tugas 2 — Database
- [x] `users`: name, email (unik), phone (unik, format 62…), gender (`L`/`P`), birth_date,
      password, email_verified_at, active_session_token (nullable).
- [x] `email_otps`: user_id, purpose (`verify`/`reset`), code_hash, expires_at, attempts,
      last_sent_at; unik pada (user_id, purpose).
- [x] `operators`: name, username (unik), password, is_active.
- [x] Model, factory, dan relasi. Jika migration `users` bawaan sudah jalan di server,
      buat migration baru, jangan ubah yang lama.

Selesai jika: `php artisan migrate:fresh` berhasil di lokal (jangan di server).

## Tugas 3 — Turnstile
- [x] Buat rule `App\Rules\Turnstile`: POST form ke
      `https://challenges.cloudflare.com/turnstile/v0/siteverify`
      dengan `secret`, `response`, `remoteip`. Gagal jika `success` bukan true atau request error.
- [x] Buat komponen Blade `<x-turnstile />`. Field: `cf-turnstile-response` (wajib).

Selesai jika: test dengan `Http::fake()` untuk hasil sukses dan gagal lulus.

## Tugas 4 — Register dan OTP
- [ ] Form: nama, email, nomor WA, jenis kelamin, tanggal lahir, password, konfirmasi, Turnstile.
- [ ] Validasi: password minimal 8 berisi huruf dan angka; nomor WA dinormalisasi
      (`08…` / `+62…` menjadi `62…`) sebelum cek unik.
- [ ] `OtpService`: 6 digit dari `random_int`, simpan `Hash::make`, berlaku 5 menit,
      maksimal 5 percobaan, kirim ulang setelah 60 detik. OTP terpakai langsung dihapus.
- [ ] Kirim email lewat queue.
- [ ] Halaman verifikasi OTP. User **belum** login sebelum OTP benar.

Selesai jika: test lulus untuk OTP benar, salah, kedaluwarsa, lewat batas, dan kirim ulang terlalu cepat.

## Tugas 5 — Login, logout, lupa password
- [ ] `/login`: email, password, Turnstile. Batasi 5 percobaan gagal per menit per email + IP.
- [ ] Password benar tetapi email belum terverifikasi: kirim OTP, arahkan ke verifikasi.
- [ ] Regenerate session setelah login; invalidate saat logout.
- [ ] Lupa password: email → OTP `reset` → password baru. Pesan respons sama walau email tidak terdaftar.
- [ ] Jangan pakai "ingat saya" di versi 1.

## Tugas 6 — Satu akun satu device
- [ ] Saat login: buat `Str::random(60)`, simpan di `users.active_session_token` dan di session.
- [ ] Middleware `single.device` pada semua route peserta:

```php
if ($request->session()->get('device_token') !== $request->user()->active_session_token) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    return redirect()->route('login')
        ->with('status', 'Akunmu dipakai di perangkat lain.');
}
```

- [ ] Untuk request AJAX, balas 401 dengan pesan yang sama.
- [ ] Reset password juga mengganti token.

Selesai jika: test dua sesi membuktikan sesi lama ditolak setelah login baru.

## Tugas 7 — Admin dan operator soal
- [ ] Admin (tanpa tabel): route di bawah `config('progressio.admin.path')`. Cek username dengan
      `hash_equals`, password dengan `Hash::check`. Simpan penanda di session setelah regenerate.
      Buat middleware `admin`.
- [ ] Jika username atau hash kosong, login admin harus selalu ditolak.
- [ ] Operator: guard `operator` + provider di `config/auth.php`, route di bawah path operator.
      Tolak akun `is_active = false`, termasuk yang sedang login.
- [ ] Halaman admin untuk membuat, menonaktifkan, dan reset password operator.
- [ ] Turnstile dan rate limit di kedua form login.

Buat hash admin: `php artisan tinker --execute="echo Hash::make('password-kamu');"`

Selesai jika: peserta, admin, dan operator tidak bisa membuka halaman peran lain.

## Tugas 8 — Landing page dan dashboard
- [ ] Ganti popup "portal sedang disiapkan": tombol **Masuk** ke `/login`,
      tombol **Daftar** di header ke `/register`. Periksa versi desktop dan menu HP.
- [ ] Dashboard peserta sederhana (nama dan tombol keluar).

## Sebelum deploy ke aaPanel
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS aktif, document root ke `public/`.
- [ ] Key Turnstile asli dan SMTP dengan SPF, DKIM, DMARC.
- [ ] Supervisor menjalankan `php artisan queue:work`.
- [ ] Backup database, lalu `php artisan migrate --force` dan `php artisan optimize`.
- [ ] Uji manual: daftar, terima OTP, login di dua HP, lupa password.
