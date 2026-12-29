# PROGRESS.md — Progressio Edu Solutions

## 1. Ringkasan Project & Stack
Aplikasi web **Progressio Edu Solutions** untuk bimbingan belajar SKD (TWK, TIU, TKP) dan persiapan seleksi sekolah kedinasan. Landing page, Fase 1 (autentikasi lengkap + login Google + tampilan dua kolom), Fase 2 (pembayaran Paycraft VA/QRIS, katalog paket, webhook, hak akses, serta panel admin transaksi), Fase 3 (bank soal, editor operator dengan Quill + KaTeX + MathLive + sanitasi HTML + media privat, penyusunan paket 110 soal oleh admin, dan import Excel), dan Fase 4 (mesin ujian CAT, detail paket, auto-save + antrean offline, timer server, pencatatan waktu per soal, penilaian idempoten + auto-submit terjadwal, hasil, pembahasan + KEY MASTER, dan retensi riwayat) sudah selesai di level kode dan test otomatis.

- **Stack**: PHP 8.3.30, Laravel 13.49.0, `laravel/socialite` ^5.33, `symfony/html-sanitizer` ^7.4, `phpoffice/phpspreadsheet` ^5.14, Blade, Alpine.js (`alpinejs` ^3.15), MySQL (lokal/produksi), SQLite `:memory:` (PHPUnit 12.5.12), Tailwind CSS 4 (`@tailwindcss/vite` ^4.0.0), Vite 8 (`^8.0.0`), `laravel-vite-plugin` ^3.1 (Bunny Fonts: Poppins 700 & Plus Jakarta Sans 400/600/700), GSAP ^3.15.1, Quill, KaTeX, MathLive, Node v22.22.0.

## 2. Status Saat Ini
- **Fase**: Fase 4 selesai + perbaikan UI menyeluruh (Admin, Operator, Peserta), potongan harga paket, dan sistem kode promo sudah di-merge ke `main`.
- **Branch aktif**: `main` (branch `ui/web-improvements` sudah di-merge ke `main` dan dihapus lokal maupun remote).
- **Deploy & Uji**: Uji otomatis seluruhnya lulus (**145 test, 1115 assertions**). Aset Vite berhasil di-build dan seluruh migration baru (`thumbnail`, `profile_photo`, `discount_amount`, `promo_codes`) sudah dijalankan di MySQL lokal.

## 3. Pekerjaan Selesai
- **Potongan Harga Paket & Sistem Kode Promo** (`ui/web-improvements`, merged ke `main`):
  - **Potongan Harga Nominal Paket**: migration `2027_01_02_000003_add_discount_amount_to_tryout_packages_table`, input potongan harga nominal (Rp) pada form tambah/ubah paket Admin, serta tampilan harga asli dicoret + badge persentase potongan besar di kiri dan harga setelah potongan di kanan pada card **Katalog Paket** & detail paket (label "Akses selamanya" dihapus pada card tanpa batas akses).
  - **Kode Promo Terstruktur**: migration `2027_01_02_000004_create_promo_codes_table_and_order_columns`, model `PromoCode` dengan `target_scope` (`tryout_package`, `all`, `bundle`, `tryout_akbar`, `class_program`) dan opsi paket spesifik, `PromoCodeService` untuk validasi peruntukan/kuota/masa berlaku, halaman Admin **Kode Promo** (`/{ADMIN_PATH}/promo-codes`), endpoint `POST /paket/{package:slug}/cek-promo`, serta input & preview potongan kode promo langsung di dalam modal pilih metode pembayaran (termasuk aktivasi langsung bila total menjadi Rp 0).
- **Perbaikan UI Portal Peserta & Thumbnail Paket** (`ui/web-improvements`, merged ke `main`):
  - Layout portal peserta baru `<x-user.layout>` dengan menu navigasi rata tengah (**Dashboard**, **Katalog Paket**, **Paket Try Out Saya**) di header berwarna biru terang pada tema terang (`#0D5EA6`–`#1673C2`, aksen emas `#FBBC30`) serta midnight navy pada tema gelap, ditambah tombol avatar lingkaran (foto profil atau ikon orang) di kanan atas yang membuka menu dropdown **Profil**, **Transaksi**, dan **Keluar**.
  - Card mobile horizontal pada **Katalog Paket** & **Paket Try Out Saya** (thumbnail di kiri, detail di tengah, tombol ikon panah di kanan, tanpa badge tipe try out).
  - Halaman **Profil Saya** (`GET /profil`, `PUT /profil`, `POST/DELETE /profil/foto`, `PUT /profil/password`, `ProfileController`, migration `2027_01_02_000002_add_profile_photo_to_users_table`) dengan tata letak mobile rata tengah, ubah data diri, modal upload + crop lingkaran interaktif berbasis Canvas, serta ganti/buat password (termasuk dukungan akun Google tanpa password lokal).
  - Halaman mandiri **Paket Try Out Saya** (`GET /paket-saya`, `packages.mine`) untuk seluruh paket yang sudah dimiliki (baik dibeli maupun gratis), sementara **Katalog Paket** (`/paket`) hanya menampilkan paket yang belum dimiliki; label katalog & detail diperbarui (hapus badge `Akses Aktif`, tombol `Buka Paket` / `Selengkapnya`, judul `Buka Paket Try Out`, thumbnail bersih tanpa badge tipe), serta alur pembelian lewat tombol **Beli** -> modal `<dialog>` pilih metode pembayaran **QRIS** (logo QRIS + keterangan *Bayar lebih mudah dari semua m-banking dan e-wallet*) -> tombol **Beli Paket**.
  - Latar portal peserta `.user-portal-bg` bertekstur halus (gradien ambient biru/emas + pola titik geometris halus) di mode terang maupun gelap.
  - Fitur **Thumbnail Foto Paket**: migration `2027_01_02_000001_add_thumbnail_to_tryout_packages_table`, upload/ganti/hapus thumbnail (JPG/PNG/WebP maks. 2 MB) pada form tambah & ubah paket Admin, route `GET /media/paket/{package}/thumbnail`, pratinjau di tabel Admin, serta tampilan cover thumbnail pada Katalog Paket, Detail Paket, dan daftar Paket Aktif di Dashboard Peserta (dengan fallback cover ber-brand Progressio bila belum ada foto).
- **Perbaikan UI Panel Operator** (`ui/web-improvements`):
  - Layout operator baru `<x-operator.layout>` dengan sidebar kiri permanen di desktop, laci `<dialog>` di HP, dan tombol **Keluar** di bagian bawah sidebar.
  - Menu **Bank Soal** dijadikan dropdown di sidebar yang memecah daftar soal ke 3 halaman terpisah: **Bank Soal TWK** (`/{OPERATOR_PATH}/soal/materi/twk`), **Bank Soal TIU** (`/{OPERATOR_PATH}/soal/materi/tiu`), dan **Bank Soal TKP** (`/{OPERATOR_PATH}/soal/materi/tkp`).
  - Tombol **Tambah Soal** disatukan di header halaman Bank Soal, dengan pilihan sub materi tetap bebas memilih seluruh materi (TWK, TIU, TKP).
  - **Import Excel** menjadi menu mandiri di sidebar.
  - Tombol **Jadikan Siap Dipakai** per soal (`PATCH /{OPERATOR_PATH}/soal/{question}/siap-dipakai`) maupun **Ubah Massal** (`PATCH /{OPERATOR_PATH}/soal/siap-dipakai-massal` via checkbox pilihan soal atau modal pilih status semua Draft / semua Diarsipkan / keduanya) melalui `QuestionService::markReady()` & `bulkMarkReady()`.
- **Perbaikan UI Panel Admin** (`ui/web-improvements`):
  - Layout admin baru `<x-admin.layout>` dengan sidebar kiri permanen di desktop, laci `<dialog>` di HP, dan tombol **Keluar Admin** di bagian bawah sidebar.
  - Halaman **Transaksi** (`/{ADMIN_PATH}/transactions`) dan **Hak Akses** (`/{ADMIN_PATH}/entitlements`) dipisah menjadi dua halaman mandiri dengan tabel data dan modal pemberian akses manual (`EntitlementManagementController`).
  - Halaman **Operator Soal** dan **Paket Try Out** diubah menjadi tabel data responsif; penambahan operator lewat tombol **Tambah Operator** (modal `<dialog>`) dan penambahan paket lewat tombol **Tambah Paket Try Out** (`/{ADMIN_PATH}/packages/create`).
  - Fitur **Tambah Soal Acak** per sub materi di halaman Susun Soal (`POST /{ADMIN_PATH}/packages/{package}/questions/random` & `PackageCompositionService::attachRandomQuestionsBySubMaterial()`), memprioritaskan soal berstatus Siap Dipakai yang belum pernah masuk paket mana pun lalu yang paling sedikit masuk paket, dengan penghitung kuota langsung.
  - Halaman manajemen **Sub Materi** (`/{ADMIN_PATH}/sub-materials`, `SubMaterialManagementController`) untuk menambah, mengubah nama/subtes (subtes terkunci jika sudah dipakai soal), dan menghapus sub materi yang belum dipakai soal, lengkap dengan audit log.
- **Fase 1 Tugas 1–8** (`14bf49a`..`4e57426`, `c82c2ea`): konfigurasi, migration (`users`, `email_otps`, `operators`), Turnstile, register + OTP queue, login/logout/lupa password, single device, admin & operator, tautan landing page & dashboard peserta.
- **Login Google & Auth Dua Kolom** (`a02331b`, `4af1226`, `5ccefdd`, merge `1285bee`): `laravel/socialite`, lengkapi profil, `<x-auth.split-layout>`, `<x-auth.google-button>`, toggle password.
- **Fase 2 Tugas 1–6** (`dbffd91`..`f205fb3`, merge `b76fe31`, fix `2263ec4`, `cdaf83c`, plus `fix/payment-status-and-timezone`): katalog paket, klien Paycraft, checkout QRIS/VA, halaman pembayaran QRIS SVG + unduh kartu PNG + batalkan pembelian (`expired`) + sinkronisasi status aktif + guard `total_received > 0` + auto-expire saat lewat batas waktu + normalisasi `expires_at` & tampilan waktu GMT+7 (`Asia/Jakarta` / WIB), webhook idempoten, kedaluwarsa otomatis, dan panel admin transaksi/akses.
- **Fase 3 Tugas 1–4 + MathLive + Seeder Lokal** (`8cfe1fa`..`b19a357`, merge `7780175`): database bank soal (`sub_materials`, `questions`, `question_options`, `package_question`, ambang batas paket), editor soal operator (Quill + KaTeX + MathLive + sanitasi HTML + media privat + mode TKP), susun paket 110 soal admin, import Excel, serta `LocalSampleQuestionsSeeder` (110 soal contoh lokal).
- **Fase 4 Tugas 1 — Database, Snapshot & Proteksi Media** (`a41e0cd`): migration `tryout_packages` (`instructions`, `group_url`), `attempt_sequences`, `attempts` (termasuk `active_lock_key` unik & `snapshot`), `attempt_answers` (unik `(attempt_id, question_id)` & `client_seq`), `attempt_media_references`; model `Attempt`, `AttemptAnswer`, `AttemptSequence`, `AttemptMediaReference`; `AttemptSnapshotService` (snapshot lengkap + proyeksi publik bebas kunci/poin/pembahasan/KEY MASTER); proteksi hapus media di `QuestionMediaService` agar gambar yang direferensikan snapshot tidak ikut terhapus saat soal diubah.
- **Fase 4 Tugas 2 — Detail Paket & Mulai Ujian** (`2073321`, `38890d6`): pembaruan halaman detail paket dengan hero paket + banner Progressio, modal pengingat `<dialog>` ("Harap dibaca terlebih dahulu" + tombol Mulai Sekarang / Batal), tata letak 2 kolom (Persiapan Tryout lipat/buka, daftar Materi, Join Grup bersyarat akses aktif, tabel & kartu Perolehan Nilai Pertama + Perolehan Nilai Terbaru, serta status kosong sebelum mengerjakan); input `instructions` dan `group_url` di panel admin paket; `ExamAttemptService` anti-duplikasi (`Cache::lock` + `lockForUpdate` + unique `active_lock_key`), melanjutkan ujian yang sudah dimulai walau masa akses habis di tengah jalan; `ExamMediaController` yang membaca media dari snapshot dan memblokir gambar pembahasan saat ujian berlangsung.
- **Fase 4 Tugas 3 — Halaman Ujian CAT & DESIGN.md** (`0076491`): pemasangan `alpinejs`, bundle Vite `resources/css/exam.css` dan `resources/js/exam.js`, halaman ujian responsif (`exam/show.blade.php`) dengan timer `HH:MM:SS` dari deadline server berbasis `performance.now()`, 5 opsi A–E, Sebelumnya/Ragu-ragu/Soal Selanjutnya, daftar soal 1–110 grid 5 kolom per subtes TWK/TIU/TKP, laci HP & modal konfirmasi Akhiri Ujian memakai `<dialog>` native, render rumus KaTeX & gambar, serta penambahan token warna + penanda non-warna 4 status nomor soal (terang & gelap) ke `DESIGN.md` dan `resources/css/app.css`.
- **Fase 4 Tugas 4 — Auto-Save, Antrean Offline & Waktu Per Soal** (`f095a3f`): `ExamAnswerService`, endpoint `POST /ujian/{attempt}/jawaban` (indikator Menyimpan/Tersimpan/Offline/Gagal, antrean `localStorage` berurutan, proteksi `client_seq` agar kiriman lama tidak menimpa baru, toleransi deadline 5 detik, hapus antrean setelah selesai), endpoint `POST /ujian/{attempt}/aktivitas` + `ExamTimingService` (waktu per soal dihitung server dari perpindahan soal & heartbeat 15 detik, jeda > 60 detik tidak dihitung), serta penolakan sesi perangkat lama (`401`) via `EnsureSingleDevice`.
- **Fase 4 Tugas 5 — Penilaian Idempoten & Auto-Submit** (`cbea70c`): endpoint `POST /ujian/{attempt}/selesai`, command terjadwal `attempts:finalize-expired` setiap menit di `routes/console.php`, `ExamScoringService` idempoten (transaksi + `lockForUpdate`, TWK/TIU benar 5 / lainnya 0, TKP poin 1–5 / kosong 0, LULUS hanya jika ketiga ambang snapshot terpenuhi), dan halaman hasil (`exam/result.blade.php`).
- **Fase 4 Tugas 6 — Pembahasan & Retensi Riwayat** (`90eee20`, `fec97d9`): halaman pembahasan (`exam/review.blade.php`) dua kolom seperti halaman ujian (1 soal aktif di kiri, dropdown materi TWK 1–30 / TIU 31–65 / TKP 66–110 + grid 5 kolom di kanan & laci HP), filter semua/salah/ragu-ragu/kosong (untuk TKP "salah" = poin < 5), poin tiap opsi TKP, kunci TWK/TIU, card Pembahasan penuh lebar (atas-bawah) dengan KEY MASTER di dalamnya, waktu pengerjaan per soal, akses ketat hanya untuk pemilik pengerjaan selesai, dan retensi otomatis (simpan pengerjaan #1 dan 2 selesai terakhir, hapus sisanya beserta file media yatim, sementara nomor pengerjaan tetap naik).

## 4. Hasil Test & Uji Manual
- **Test otomatis** (`php artisan test`): **145 lulus, 0 gagal (1115 assertions)** via SQLite `:memory:` (mencakup Fase 1–4, perbaikan UI Admin/Operator/Peserta, potongan harga paket, dan sistem kode promo).
- **Asset build** (`npm.cmd run build`): berhasil (termasuk bundle baru `exam.css`, `exam.js`, `alpinejs`, dan KaTeX self-hosted).
- **Migration lokal**: 5 migration Fase 4 (`2027_01_01_000001`..`2027_01_01_000005`) berhasil dijalankan di MySQL lokal.
- **Uji manual**:
  - Fase 2 lokal (checkout QRIS, QRIS SVG, unduh PNG, batal, bayar nyata -> Lunas + akses terbuka): **sudah diverifikasi di lokal**.
  - Fase 3 lokal (editor soal + MathLive + mode TKP + susun paket + import Excel): **sudah diverifikasi awal**.
  - Fase 4 lokal (ujian CAT di desktop & HP: refresh, matikan internet lalu nyalakan, tutup browser, pindah perangkat, auto-submit): **siap diuji manual**.
  - Webhook Paycraft produksi & OTP Gmail produksi: **menunggu deploy**.

## 5. Peta Singkat Aplikasi
- **Route peserta** (`auth`, `single.device`, `profile.complete`): `/dashboard`, `/profil`, `/profil/foto`, `/profil/password`, `/paket`, `/paket-saya`, `/paket/{package:slug}`, `POST /paket/{package:slug}/checkout`, `POST /paket/{package:slug}/mulai`, `/ujian/{attempt}`, `POST /ujian/{attempt}/jawaban`, `POST /ujian/{attempt}/aktivitas`, `POST /ujian/{attempt}/selesai`, `/ujian/{attempt}/hasil`, `/ujian/{attempt}/pembahasan`, `GET /ujian/{attempt}/media/{position}/{slot}`, `/transaksi`, `/transaksi/{order}`, `GET /transaksi/{order}/status`, `POST /transaksi/{order}/batal`.
- **Route media soal privat**: `GET /media/soal/{question}/{slot}` (`body`, `explanation`, `option-A`..`option-E`) untuk admin/operator/peserta ber-entitlement aktif.
- **Route operator** (`/{OPERATOR_PATH}`, middleware `operator.active`): `/`, `/soal*`, `/soal/materi/{twk|tiu|tkp}`, `PATCH /soal/{question}/siap-dipakai`, `/soal/import*`.
- **Route admin** (`/{ADMIN_PATH}`, middleware `admin`): `/operators*`, `/packages*` (termasuk `/packages/create`), `/packages/{package}/questions*` (termasuk `POST .../questions/random`), `/sub-materials*`, `/promo-codes*`, `/transactions*`, `/entitlements*`.
- **Route webhook** (bebas CSRF): `POST /webhooks/paycraft/va`, `POST /webhooks/paycraft/qris`.
- **Command terjadwal** (`routes/console.php`): `orders:expire-pending` (tiap 5 menit, `withoutOverlapping`), `attempts:finalize-expired` (tiap menit, `withoutOverlapping`).
- **Tabel**: `users`, `email_otps`, `operators`, `tryout_packages`, `orders`, `payments`, `entitlements`, `webhook_logs`, `audit_logs`, `sub_materials`, `questions`, `question_options`, `package_question`, `attempt_sequences`, `attempts`, `attempt_answers`, `attempt_media_references`, `sessions`, `jobs`, `failed_jobs`, `cache`.

## 6. Keputusan Teknis & Bagian Terisolasi
- **Paycraft**: nama HTTP header signature webhook diisolasi di `config('paycraft.webhook_signature_header')` & `PaycraftWebhookVerifier`; normalisasi respons JSON di `PaycraftClient::normalizePaymentResponse()`.
- **Media Soal & Snapshot Privat**: gambar soal/opsi/pembahasan disimpan di disk `local` (`storage/app/private/question-media/...`) dengan nama UUID acak. Path gambar dalam snapshot dicatat di `attempt_media_references` agar tidak ikut terhapus saat soal diubah, dan disajikan lewat `ExamMediaController` yang membaca snapshot serta memblokir slot `explanation` sebelum ujian selesai.
- **Driver Cache/Session/Queue Bebas Redis**: lock mulai ujian memakai facade `Cache::lock(...)` bawaan Laravel agar driver tetap bisa diganti lewat `.env` (database/file/Redis) tanpa mewajibkan Redis.
- **Anti-duplikasi & Urutan Jawaban**: `attempt_sequences` + `active_lock_key` unik di DB menjamin maksimal 1 pengerjaan aktif per peserta+paket dan nomor pengerjaan tetap naik walau riwayat lama dihapus; `client_seq` pada `attempt_answers` mencegah kiriman lama menimpa jawaban lebih baru.

## 7. Variabel `.env` yang Dibutuhkan (Nama Saja)
- Aplikasi & DB: `APP_ENV`, `APP_DEBUG`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`.
- Auth & Keamanan: `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `ADMIN_PATH`, `ADMIN_NAME`, `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`, `OPERATOR_PATH`.
- Email: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
- Paycraft: `PAYCRAFT_BASE_URL`, `PAYCRAFT_API_KEY`, `PAYCRAFT_WEBHOOK_SECRET`, `PAYCRAFT_WEBHOOK_SIGNATURE_HEADER`, `PAYCRAFT_PAID_STATUSES`, `PAYCRAFT_ENABLED_METHODS` (default `qris`).

## 8. Bug, Utang Teknis & Belum Dikerjakan
- Konfirmasi nama HTTP header signature webhook Paycraft & uji end-to-end di sandbox/produksi.
- Pengiriman email OTP Gmail di server produksi dan uji manual responsif terang/gelap di perangkat nyata.
- Data placeholder `[ISI: ...]` di `config/landing.php` belum diisi.
- Di luar Fase 4: report & statistik waktu peserta (Fase 5 — data `seconds_spent` per soal sudah tercatat di Fase 4), bundling & Try Out Akbar + leaderboard (Fase 6), video/grup/kelas offline (Fase 7).

## 9. Langkah Berikutnya
- Lanjut ke **Fase 5 — Report Pengerjaan & Statistik Waktu** (memanfaatkan data `seconds_spent` per soal dan pengerjaan pertama yang sudah tercatat di Fase 4).
- Uji webhook Paycraft & OTP Gmail di server produksi setelah deploy.

## 10. Aturan Kerja
- Baca `DESIGN.md` sebelum membuat/mengubah UI (semantic token, terang/gelap, mobile-first, tanpa em dash/emoji).
- Satu branch per fase, commit lokal per tugas setelah semua test lulus.
- Jangan push, merge, ganti branch, atau ubah riwayat git tanpa izin.
- Jangan sentuh server/database produksi, jangan tambah package tanpa izin, jangan commit `.env`, secret, atau dokumentasi Paycraft.
