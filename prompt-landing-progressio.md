# Tugas: Landing page Progressio Edu Solutions

Buat landing page di project Laravel ini untuk bimbel SKD dan seleksi sekolah kedinasan.
Gunakan skill: ui-ux-pro-max, antislop, taste-skill, theme, frontend-design. Baca semuanya sebelum menulis kode. Kalau ada yang tidak terpasang, beri tahu saya.

## Sebelum coding
1. Periksa versi Laravel, Tailwind, Vite, dan struktur view yang sudah ada. Ikuti itu, jangan pasang ulang.
2. Tampilkan rencana singkat (warna, tipografi, wireframe), tunggu persetujuan saya.

## Brand
- Nama: Progressio Edu Solutions
- Tagline: "Progress Today, Success Tomorrow"
- Logo: `public/images/logo.png` (pangkas ruang kosongnya; untuk latar navy, tanyakan dulu versi putihnya)
- Audiens: siswa SMA/lulusan yang mengejar sekolah kedinasan, dan orang tuanya
- Tujuan utama: chat WhatsApp untuk konsultasi

## Warna (diambil dari logo)
- `navy` #003461: primer (teks judul, tombol, footer)
- `gold` #F4A93C: sekunder (panah, aksen)
- `yellow` #FBBC30: sekunder (highlight, tombol di atas navy)
- `gold-deep` #E49A39: hover dan bayangan lipatan
- `white` #FFFFFF dan `mist` #F3F6FA: latar
Jangan pakai teks kuning/emas di atas putih (kontras kurang). Tombol kuning memakai teks navy.

## Tipografi
Judul: Poppins 700 (senada dengan logo). Isi: Plus Jakarta Sans 400/600.

## Referensi (ambil strukturnya, jangan tiru tampilan atau teksnya)
- viracun.id: paket bimbel dan tryout dengan harga terbuka, rincian jumlah pertemuan dan fasilitas, FAQ
- Privat Al Faiz (YouTube): pembahasan per materi TWK/TIU/TKP, gaya ceria
- studikedinasan.id dan bimbelkedinasan.id: alur belajar video + live class + tryout CAT

## Susunan halaman
1. Navbar sticky: logo, Program, Alur, Biaya, FAQ, tombol "Konsultasi via WhatsApp"
2. Hero rata kiri: judul tentang persiapan SKD kedinasan, tagline, 2 tombol ("Konsultasi via WhatsApp", "Lihat program"). Kanan: tiruan layar CAT berisi satu soal contoh yang bisa dijawab, muncul pembahasan singkat
3. Komposisi SKD: TWK 30 soal, TIU 35 soal, TKP 45 soal, total 110 soal dalam 100 menit. Lebar tiap bagian proporsional dengan jumlah soal
4. Program: kelas SKD, tryout CAT, kelas tahap lanjutan
5. Alur belajar (memang berurutan): tes awal, materi, drilling, tryout, evaluasi
6. Biaya: kartu paket
7. Pengajar dan testimoni
8. FAQ (accordion)
9. CTA penutup dan footer

## Animasi scroll (GSAP + ScrollTrigger via npm)
- Elemen utama: garis panah emas seperti di logo (SVG path) yang tergambar mengikuti scroll, menghubungkan langkah di Alur belajar
- Bar komposisi SKD mengisi saat terlihat
- Sisanya cukup reveal halus sekali jalan, jangan semua elemen fade-up
- Hormati `prefers-reduced-motion`; konten tetap terlihat tanpa JavaScript

## Aturan antislop
- Jangan mengarang testimoni, jumlah alumni, persentase kelulusan, nama pengajar, atau harga
- Jangan menjanjikan "pasti lolos"
- Data yang belum ada ditandai `[ISI: ...]`
- Tanpa gradasi ungu, glassmorphism, emoji sebagai ikon, atau eyebrow huruf kapital di tiap section
- Bahasa Indonesia yang santai tapi sopan

## Teknis
- Blade: `layouts/app.blade.php`, `pages/landing.blade.php`, satu komponen per section di `components/landing/`
- Konten paket, FAQ, testimoni, dan nomor WhatsApp di `config/landing.php`
- Route `/` ke view landing
- Mobile-first, cek di 360px, 768px, 1280px; fokus keyboard terlihat; meta title, description, Open Graph

## Selesai jika
`npm run build` sukses, tidak ada error console, tidak ada scroll horizontal, dan kamu sudah cek screenshot desktop serta mobile. Laporkan semua `[ISI]` yang masih perlu saya lengkapi.
