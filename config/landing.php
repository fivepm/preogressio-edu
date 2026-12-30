<?php

return [
    'brand' => [
        'name' => 'Progressio Edu Solutions',
        'short_name' => 'Progressio',
        'tagline' => 'Progress Today, Success Tomorrow',
        'logo_path' => 'images/logo.png',
        'icon_path' => 'images/icon.png',
        'logo_width' => 1755,
        'logo_height' => 694,
    ],

    'meta' => [
        'title' => 'Progressio Edu Solutions | Bimbel SKD & Seleksi Sekolah Kedinasan',
        'description' => 'Bimbingan belajar SKD (TWK, TIU, TKP) dan persiapan seleksi sekolah kedinasan dengan materi terstruktur, tryout CAT, dan evaluasi rutin.',
        'og_image' => 'images/logo.png',
    ],

    'contact' => [
        'whatsapp_number' => '628218100035',
        'whatsapp_display' => '082-181-000-35',
        'whatsapp_default_message' => 'Halo admin Progressio Edu Solutions, saya ingin konsultasi mengenai program persiapan SKD dan sekolah kedinasan.',
        'instagram' => '@progressio_edu',
        'email' => 'progressioedusolutions@gmail.com',
        'address' => 'Sleman, Daerah Istimewa Yogyakarta',
        'hours' => 'Senin-Sabtu 08.00-20.00 WIB',
    ],

    'navigation' => [
        ['label' => 'Program', 'href' => '#program'],
        ['label' => 'Alur', 'href' => '#alur'],
        ['label' => 'Biaya', 'href' => '#biaya'],
        ['label' => 'FAQ', 'href' => '#faq'],
    ],

    'hero' => [
        'title' => 'Persiapan SKD dan Seleksi Sekolah Kedinasan yang Terukur',
        'subtitle' => 'Belajar TWK, TIU, dan TKP dari dasar sampai siap ujian CAT. Didampingi jadwal latihan rutin, pembahasan soal yang jelas, dan laporan progres yang bisa dipantau orang tua.',
        'primary_cta' => 'Konsultasi via WhatsApp',
        'secondary_cta' => 'Lihat program',
        'cat_demo' => [
            'exam_title' => 'Simulasi CAT SKD',
            'category' => 'TIU (Tes Intelegensia Umum)',
            'time_label' => '100:00',
            'questions' => [
                [
                    'subtopic' => 'TIU - Deret Angka',
                    'question' => 'Perhatikan pola deret angka berikut: 4, 7, 13, 25, 49, ... Angka yang tepat untuk melengkapi deret tersebut adalah:',
                    'options' => [
                        ['key' => 'A', 'text' => '85'],
                        ['key' => 'B', 'text' => '91'],
                        ['key' => 'C', 'text' => '97'],
                        ['key' => 'D', 'text' => '98'],
                        ['key' => 'E', 'text' => '103'],
                    ],
                    'correct_key' => 'C',
                    'explanation' => 'Selisih antarangka selalu dikali dua: +3, +6, +12, +24, lalu +48. Jadi 49 + 48 = 97.',
                ],
                [
                    'subtopic' => 'TIU - Silogisme',
                    'question' => 'Semua taruna baru lulus seleksi SKD. Sebagian peserta bimbel adalah taruna baru. Kesimpulan yang paling tepat adalah:',
                    'options' => [
                        ['key' => 'A', 'text' => 'Sebagian peserta bimbel lulus seleksi SKD'],
                        ['key' => 'B', 'text' => 'Semua peserta bimbel adalah taruna baru'],
                        ['key' => 'C', 'text' => 'Semua yang lulus SKD adalah peserta bimbel'],
                        ['key' => 'D', 'text' => 'Sebagian taruna baru tidak lulus SKD'],
                        ['key' => 'E', 'text' => 'Tidak ada peserta bimbel yang lulus SKD'],
                    ],
                    'correct_key' => 'A',
                    'explanation' => 'Karena sebagian peserta bimbel termasuk taruna baru, dan semua taruna baru lulus SKD, maka sebagian peserta bimbel pasti lulus seleksi SKD.',
                ],
                [
                    'subtopic' => 'TIU - Analogi Verbal',
                    'question' => 'KOMPAS : ARAH = TERMOMETER : ...',
                    'options' => [
                        ['key' => 'A', 'text' => 'Cuaca'],
                        ['key' => 'B', 'text' => 'Panas'],
                        ['key' => 'C', 'text' => 'Suhu'],
                        ['key' => 'D', 'text' => 'Celcius'],
                        ['key' => 'E', 'text' => 'Raksa'],
                    ],
                    'correct_key' => 'C',
                    'explanation' => 'Hubungan fungsi alat: kompas digunakan untuk menunjukkan atau mengukur arah, sedangkan termometer untuk mengukur suhu.',
                ],
                [
                    'subtopic' => 'TIU - Aritmetika Sosial',
                    'question' => 'Harga sebuah modul latihan SKD adalah Rp80.000. Jika mendapat diskon 15%, harga yang harus dibayar adalah:',
                    'options' => [
                        ['key' => 'A', 'text' => 'Rp64.000'],
                        ['key' => 'B', 'text' => 'Rp65.000'],
                        ['key' => 'C', 'text' => 'Rp66.000'],
                        ['key' => 'D', 'text' => 'Rp68.000'],
                        ['key' => 'E', 'text' => 'Rp72.000'],
                    ],
                    'correct_key' => 'D',
                    'explanation' => 'Potongan harga 15% x Rp80.000 = Rp12.000. Jadi harga setelah diskon adalah Rp80.000 - Rp12.000 = Rp68.000.',
                ],
                [
                    'subtopic' => 'TIU - Deret Angka',
                    'question' => 'Lanjutkan pola bilangan berikut: 5, 10, 8, 13, 11, 16, ...',
                    'options' => [
                        ['key' => 'A', 'text' => '12'],
                        ['key' => 'B', 'text' => '14'],
                        ['key' => 'C', 'text' => '18'],
                        ['key' => 'D', 'text' => '19'],
                        ['key' => 'E', 'text' => '21'],
                    ],
                    'correct_key' => 'B',
                    'explanation' => 'Pola bergantian +5 lalu -2 secara berulang (5+5=10, 10-2=8, 8+5=13, 13-2=11, 11+5=16). Langkah berikutnya 16 - 2 = 14.',
                ],
                [
                    'subtopic' => 'TIU - Perbandingan Berbalik Nilai',
                    'question' => 'Sebuah pekerjaan selesai dalam 12 hari oleh 6 orang. Jika dikerjakan oleh 9 orang dengan kecepatan sama, pekerjaan selesai dalam:',
                    'options' => [
                        ['key' => 'A', 'text' => '6 hari'],
                        ['key' => 'B', 'text' => '7 hari'],
                        ['key' => 'C', 'text' => '8 hari'],
                        ['key' => 'D', 'text' => '9 hari'],
                        ['key' => 'E', 'text' => '10 hari'],
                    ],
                    'correct_key' => 'C',
                    'explanation' => 'Perbandingan berbalik nilai: (12 hari x 6 orang) dibagi 9 orang = 72 / 9 = 8 hari.',
                ],
                [
                    'subtopic' => 'TIU - Jarak dan Waktu',
                    'question' => 'Dina berangkat ke lokasi ujian CAT berjarak 45 km dengan kecepatan rata-rata 60 km/jam. Waktu tempuh Dina adalah:',
                    'options' => [
                        ['key' => 'A', 'text' => '45 menit'],
                        ['key' => 'B', 'text' => '40 menit'],
                        ['key' => 'C', 'text' => '50 menit'],
                        ['key' => 'D', 'text' => '55 menit'],
                        ['key' => 'E', 'text' => '75 menit'],
                    ],
                    'correct_key' => 'A',
                    'explanation' => 'Waktu = Jarak / Kecepatan = 45 / 60 jam = 3/4 jam = 45 menit.',
                ],
                [
                    'subtopic' => 'TIU - Analogi Verbal',
                    'question' => 'ARSITEK : BANGUNAN = KOREOGRAFER : ...',
                    'options' => [
                        ['key' => 'A', 'text' => 'Panggung'],
                        ['key' => 'B', 'text' => 'Tari'],
                        ['key' => 'C', 'text' => 'Musik'],
                        ['key' => 'D', 'text' => 'Kostum'],
                        ['key' => 'E', 'text' => 'Teater'],
                    ],
                    'correct_key' => 'B',
                    'explanation' => 'Arsitek bertugas merancang bangunan, sedangkan koreografer bertugas merancang gerakan tari.',
                ],
                [
                    'subtopic' => 'TIU - Perbandingan Kuantitatif',
                    'question' => 'Jika x = 3/4 dan y = 0,78, maka hubungan yang tepat antara x dan y adalah:',
                    'options' => [
                        ['key' => 'A', 'text' => 'x > y'],
                        ['key' => 'B', 'text' => 'x < y'],
                        ['key' => 'C', 'text' => 'x = y'],
                        ['key' => 'D', 'text' => 'x = 2y'],
                        ['key' => 'E', 'text' => 'Hubungan tidak dapat ditentukan'],
                    ],
                    'correct_key' => 'B',
                    'explanation' => 'Ubah pecahan ke desimal: x = 3/4 = 0,75. Karena 0,75 lebih kecil dari 0,78, maka x < y.',
                ],
                [
                    'subtopic' => 'TIU - Penalaran Analitis',
                    'question' => 'Nilai TIU Raka lebih tinggi dari Bima. Nilai Citra lebih rendah dari Bima, tetapi lebih tinggi dari Dimas. Siapa yang nilainya tertinggi?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Raka'],
                        ['key' => 'B', 'text' => 'Bima'],
                        ['key' => 'C', 'text' => 'Citra'],
                        ['key' => 'D', 'text' => 'Dimas'],
                        ['key' => 'E', 'text' => 'Raka dan Bima sama'],
                    ],
                    'correct_key' => 'A',
                    'explanation' => 'Urutan nilai dari tertinggi ke terendah adalah Raka > Bima > Citra > Dimas. Jadi nilai tertinggi dimiliki Raka.',
                ],
            ],
        ],
        'slides' => [
            [
                'id' => 'info-cpns',
                'nav_label' => 'Info CPNS',
                'header_label' => 'Info CPNS & Kedinasan',
                'tag' => 'Update Resmi BKN',
                'title' => 'Jadwal SKD CPNS 2026 Resmi Dirilis: 2–21 Februari 2027!',
                'summary' => 'Pendaftaran 154.052 formasi CPNS telah ditutup. Saatnya fokus penuh menembus Passing Grade (TWK 65, TIU 80, TKP 166) dan kisi-kisi baru KepmenPAN-RB No. 674/2026 (Penalaran Induktif & Matriks).',
                'points' => [
                    'Jadwal penting: Hasil Administrasi 5–8 Jan 2027 | Pelaksanaan SKD 2–21 Feb 2027',
                    'Instansi terkait: CPNS Instansi Pusat & Daerah (154.052 formasi) + Persiapan Kedinasan 2027',
                    'Sumber info resmi: BKN (sscasn.bkn.go.id) & KemenPAN-RB (KepmenPAN-RB No. 674/2026)',
                ],
                'cta_label' => 'Tanya Info Seleksi via WhatsApp',
                'wa_message' => 'Halo admin Progressio, saya ingin bertanya tentang jadwal SKD CPNS 2026/2027 dan kisi-kisi terbaru.',
            ],
            [
                'id' => 'promo',
                'nav_label' => 'Promo',
                'header_label' => 'Promo Pendaftaran',
                'tag' => 'Promo Ngebut SKD',
                'title' => 'Promo Tahun Baru: Diskon 25% + Bonus Ajak Teman',
                'summary' => 'Waktu menuju SKD Februari 2027 tinggal hitungan minggu! Amankan kursi Kelas Intensif SKD atau Paket Tryout CAT dengan potongan khusus pendaftaran awal tahun & daftar bareng teman.',
                'points' => [
                    'Nominal / potongan: Diskon 25% (Daftar Mandiri) atau ekstra potongan Rp50.000/orang (Daftar Berdua)',
                    'Berlaku untuk paket: Kelas Intensif SKD 2026 & Paket Bundling Tryout CAT HOTS',
                    'Batas waktu promo: Berlaku hingga 10 Januari 2027 (Kuota terbatas)',
                ],
                'cta_label' => 'Klaim Info Promo via WhatsApp',
                'wa_message' => 'Halo admin Progressio, saya ingin klaim Promo Tahun Baru untuk persiapan SKD CPNS.',
            ],
            [
                'id' => 'tryout-akbar',
                'nav_label' => 'Try Out Akbar',
                'header_label' => 'Try Out Akbar CAT SKD',
                'tag' => 'Agenda Terdekat',
                'title' => 'Try Out Akbar Nasional SKD 2026 — Edisi Kisi-Kisi Baru',
                'summary' => 'Uji kesiapanmu sebelum hari-H! Rasakan simulasi CAT 110 soal dalam 100 menit serentak dengan soal HOTS terbaru (termasuk Penalaran Induktif & Matriks), lengkap dengan ranking dan pembahasan.',
                'points' => [
                    'Pelaksanaan: Minggu, 4 Januari 2027 | Sesi fleksibel (08.00 – 21.00 WIB)',
                    'Biaya pendaftaran: GRATIS (Syarat follow & share) atau Rp15.000 (Tanpa syarat + PDF Pembahasan)',
                    'Fasilitas: 110 soal SKD standar KepmenPAN-RB 674/2026, sistem CAT, pemeringkatan & pembahasan',
                ],
                'cta_label' => 'Daftar Try Out Akbar via WhatsApp',
                'wa_message' => 'Halo admin Progressio, saya ingin mendaftar Try Out Akbar Nasional CAT SKD edisi 11 Januari 2027.',
            ],
        ],
    ],

    'skd_composition' => [
        'title' => 'Pahami Komposisi Soal SKD Sebelum Mulai Belajar',
        'subtitle' => 'Seleksi Kompetensi Dasar terdiri dari 110 soal yang dikerjakan dalam 100 menit. Setiap subtes punya bobot dan karakter soal berbeda sehingga butuh strategi waktu yang tepat.',
        'total_questions' => 110,
        'total_minutes' => 100,
        'sections' => [
            [
                'code' => 'TWK',
                'name' => 'Tes Wawasan Kebangsaan',
                'count' => 30,
                'percentage' => 27.27,
                'bar_color' => '#003461',
                'text_color' => '#FFFFFF',
                'description' => 'Menguji pemahaman nasionalisme, integritas, bela negara, pilar negara, dan bahasa negara.',
            ],
            [
                'code' => 'TIU',
                'name' => 'Tes Intelegensia Umum',
                'count' => 35,
                'percentage' => 31.82,
                'bar_color' => '#1D5B90',
                'text_color' => '#FFFFFF',
                'description' => 'Mengukur kemampuan verbal, numerik, deret, silogisme, dan penalaran figural secara cepat.',
            ],
            [
                'code' => 'TKP',
                'name' => 'Tes Karakteristik Pribadi',
                'count' => 45,
                'percentage' => 40.91,
                'bar_color' => '#F4A93C',
                'text_color' => '#003461',
                'description' => 'Menilai pelayanan publik, jejaring kerja, sosial budaya, TIK, profesionalisme, dan anti radikalisme.',
            ],
        ],
    ],

    'programs' => [
        'title' => 'Pilihan Program Sesuai Tahap Persiapanmu',
        'subtitle' => 'Setiap program dirancang agar siswa memahami konsep materi sekaligus terbiasa dengan ritme ujian berbasis komputer.',
        'items' => [
            [
                'id' => 'kelas-skd',
                'title' => 'Kelas Persiapan SKD',
                'featured' => true,
                'summary' => 'Program utama untuk membangun fondasi TWK, TIU, dan TKP secara runtut dari konsep dasar hingga latihan soal bertingkat.',
                'highlights' => [
                    'Materi video terstruktur per topik TWK, TIU, dan TKP',
                    'Sesi live class interaktif dan tanya jawab bersama pengajar',
                    'Drilling soal harian serta evaluasi skor berkala',
                    'Jadwal dan durasi: [ISI: jumlah pertemuan dan durasi program]',
                ],
                'cta_label' => 'Tanya Kelas SKD',
                'wa_message' => 'Halo admin Progressio, saya ingin bertanya tentang Kelas Persiapan SKD.',
            ],
            [
                'id' => 'tryout-cat',
                'title' => 'Tryout CAT Berkala',
                'featured' => false,
                'summary' => 'Simulasi ujian dengan tampilan dan batas waktu 100 menit menyerupai sistem CAT resmi, lengkap dengan pembahasan tiap soal.',
                'highlights' => [
                    '110 soal sesuai komposisi TWK, TIU, dan TKP',
                    'Analisis waktu pengerjaan dan peta kelemahan subtes',
                    'Frekuensi pelaksanaan: [ISI: jadwal atau jumlah paket tryout]',
                ],
                'cta_label' => 'Tanya Tryout CAT',
                'wa_message' => 'Halo admin Progressio, saya ingin bertanya tentang program Tryout CAT.',
            ],
            [
                'id' => 'kelas-lanjutan',
                'title' => 'Kelas Tahap Lanjutan',
                'featured' => false,
                'summary' => 'Pendampingan bagi peserta yang mempersiapkan tahapan setelah SKD sesuai kebutuhan masing-masing sekolah kedinasan.',
                'highlights' => [
                    'Pembekalan psikotes, wawancara, dan tahapan lanjutan terkait',
                    'Cakupan instansi & materi: [ISI: daftar materi tahap lanjutan yang dibuka]',
                    'Format bimbingan: [ISI: online/offline dan jumlah sesi]',
                ],
                'cta_label' => 'Tanya Kelas Lanjutan',
                'wa_message' => 'Halo admin Progressio, saya ingin bertanya tentang Kelas Tahap Lanjutan.',
            ],
        ],
    ],

    'learning_flow' => [
        'title' => 'Alur Belajar yang Runtut dari Awal Sampai Evaluasi',
        'subtitle' => 'Bukan sekadar menghafal soal. Lima langkah ini membantu kamu melihat titik awal, memperbaiki kelemahan, dan memantau perkembangan setiap pekan.',
        'steps' => [
            [
                'number' => '01',
                'title' => 'Tes Awal',
                'description' => 'Pemetaan kemampuan awal pada TWK, TIU, dan TKP untuk tahu materi mana yang perlu diprioritaskan.',
            ],
            [
                'number' => '02',
                'title' => 'Materi',
                'description' => 'Pembahasan konsep inti lewat video dan kelas live dengan bahasa yang mudah dipahami siswa SMA maupun lulusan.',
            ],
            [
                'number' => '03',
                'title' => 'Drilling',
                'description' => 'Latihan soal bertahap per submateri agar terbiasa mengenali pola soal tanpa panik saat waktu berjalan.',
            ],
            [
                'number' => '04',
                'title' => 'Tryout',
                'description' => 'Simulasi ujian CAT penuh 110 soal dalam 100 menit untuk melatih fokus dan manajemen waktu.',
            ],
            [
                'number' => '05',
                'title' => 'Evaluasi',
                'description' => 'Review hasil tryout bersama pengajar untuk menutup celah kesalahan sebelum masuk siklus latihan berikutnya.',
            ],
        ],
    ],

    'pricing' => [
        'title' => 'Paket Belajar dengan Rincian Terbuka',
        'subtitle' => 'Semua detail fasilitas dan biaya disampaikan di depan agar siswa dan orang tua bisa memilih dengan tenang. Konsultasikan dulu jika masih ragu menentukan paket.',
        'packages' => [
            [
                'name' => 'Paket Tryout CAT',
                'audience' => 'Untuk kamu yang sudah belajar mandiri dan ingin melatih kecepatan ujian.',
                'price' => '[ISI: Rp xxx.xxx]',
                'period' => '[ISI: masa aktif / jumlah tryout]',
                'highlighted' => false,
                'features' => [
                    '[ISI: Jumlah] paket tryout CAT SKD (110 soal, 100 menit)',
                    'Pembahasan tertulis/video setiap nomor soal',
                    'Laporan skor per subtes TWK, TIU, dan TKP',
                    'Akses riwayat pengerjaan untuk bahan evaluasi',
                ],
                'cta_label' => 'Konsultasi Paket Tryout',
                'wa_message' => 'Halo admin Progressio, saya ingin tanya detail Paket Tryout CAT.',
            ],
            [
                'name' => 'Paket Intensif SKD',
                'audience' => 'Untuk persiapan menyeluruh dari pemahaman materi sampai simulasi rutin.',
                'price' => '[ISI: Rp xxx.xxx]',
                'period' => '[ISI: durasi belajar, misal per batch / bulan]',
                'highlighted' => true,
                'features' => [
                    'Tes diagnostik awal dan pemetaan target belajar',
                    '[ISI: Jumlah] pertemuan live class TWK, TIU, dan TKP',
                    'Akses rekaman kelas dan modul latihan terstruktur',
                    '[ISI: Jumlah] kali tryout CAT berkala + sesi evaluasi',
                    'Grup diskusi belajar bersama pengajar',
                ],
                'cta_label' => 'Konsultasi Paket SKD',
                'wa_message' => 'Halo admin Progressio, saya ingin tanya detail Paket Intensif SKD.',
            ],
            [
                'name' => 'Paket Tahap Lanjutan',
                'audience' => 'Untuk pendampingan seleksi lanjutan sesuai instansi kedinasan tujuan.',
                'price' => '[ISI: Rp xxx.xxx]',
                'period' => '[ISI: durasi / jumlah sesi]',
                'highlighted' => false,
                'features' => [
                    'Sesi persiapan [ISI: psikotes / wawancara / kesehatan / kesamaptaan]',
                    'Simulasi dan umpan balik personal dari pengajar',
                    '[ISI: Jumlah] pertemuan bimbingan terarah',
                    'Konsultasi strategi menghadapi tahapan seleksi',
                ],
                'cta_label' => 'Konsultasi Paket Lanjutan',
                'wa_message' => 'Halo admin Progressio, saya ingin tanya detail Paket Tahap Lanjutan.',
            ],
        ],
    ],

    'mentors_testimonials' => [
        'title' => 'Tim Pengajar dan Cerita Peserta',
        'subtitle' => 'Bagian ini memuat profil pengajar dan ulasan nyata dari peserta. Data asli akan ditampilkan setelah dilengkapi oleh tim Progressio.',
        'mentors' => [
            [
                'initials' => 'TW',
                'name' => '[ISI: Nama Pengajar TWK]',
                'role' => 'Pengajar TWK',
                'bio' => '[ISI: Latar belakang pendidikan atau pengalaman mengajar TWK secara singkat]',
            ],
            [
                'initials' => 'TI',
                'name' => '[ISI: Nama Pengajar TIU]',
                'role' => 'Pengajar TIU',
                'bio' => '[ISI: Latar belakang pendidikan atau pengalaman mengajar TIU secara singkat]',
            ],
            [
                'initials' => 'TK',
                'name' => '[ISI: Nama Pengajar TKP]',
                'role' => 'Pengajar TKP',
                'bio' => '[ISI: Latar belakang pendidikan atau pengalaman mengajar TKP secara singkat]',
            ],
        ],
        'testimonials' => [
            [
                'quote' => '[ISI: Testimoni asli peserta mengenai pengalaman belajar, kejelasan materi, atau evaluasi tryout di Progressio.]',
                'author' => '[ISI: Nama Peserta]',
                'context' => '[ISI: Asal sekolah / tahun mengikuti bimbingan]',
            ],
            [
                'quote' => '[ISI: Testimoni asli peserta atau orang tua mengenai perkembangan selama mengikuti program.]',
                'author' => '[ISI: Nama Peserta / Orang Tua]',
                'context' => '[ISI: Asal sekolah / program yang diikuti]',
            ],
        ],
    ],

    'faq' => [
        'title' => 'Pertanyaan yang Sering Ditanyakan',
        'subtitle' => 'Masih ada hal yang ingin dipastikan sebelum mendaftar? Kamu atau orang tua bisa langsung tanya ke admin kami lewat WhatsApp.',
        'items' => [
            [
                'question' => 'Apakah program ini cocok untuk siswa kelas 11, kelas 12, maupun lulusan (gap year)?',
                'answer' => 'Cocok. Materi disusun dari konsep dasar sehingga siswa kelas 11 atau 12 bisa mulai mencicil persiapan tanpa mengganggu jadwal sekolah, sementara lulusan bisa langsung fokus mendalami latihan dan tryout.',
            ],
            [
                'question' => 'Bagaimana format kelasnya, apakah online, offline, atau bisa ikut rekaman?',
                'answer' => '[ISI: Jelaskan format kelas yang tersedia saat ini, apakah full online via Zoom, tatap muka di lokasi tertentu, dan apakah rekaman kelas bisa diakses ulang.]',
            ],
            [
                'question' => 'Apakah ada jaminan pasti lolos sekolah kedinasan?',
                'answer' => 'Tidak ada bimbel yang bisa menjamin kelulusan karena hasil akhir ditentukan oleh usaha peserta dan kebijakan seleksi resmi. Fokus kami adalah membantu persiapanmu lebih terarah lewat materi, latihan rutin, dan evaluasi yang jujur.',
            ],
            [
                'question' => 'Apakah orang tua bisa memantau perkembangan belajar anak?',
                'answer' => 'Bisa. Hasil tryout dan catatan evaluasi belajar bisa dijadikan bahan pantauan bersama agar orang tua tahu perkembangan skor TWK, TIU, dan TKP dari waktu ke waktu.',
            ],
            [
                'question' => 'Kapan jadwal kelas terdekat dimulai dan bagaimana cara mendaftar?',
                'answer' => 'Jadwal batch terdekat: [ISI: tanggal mulai batch berikutnya]. Untuk mendaftar atau berkonsultasi terlebih dahulu, cukup klik tombol Konsultasi via WhatsApp di halaman ini.',
            ],
        ],
    ],

    'closing_cta' => [
        'title' => 'Bingung Mulai Persiapan dari Mana?',
        'subtitle' => 'Ceritakan target sekolah kedinasanmu dan kondisi belajarmu sekarang. Tim kami siap membantu memilihkan alur belajar yang paling pas, tanpa paksaan daftar.',
        'button_label' => 'Konsultasi via WhatsApp',
    ],
];
