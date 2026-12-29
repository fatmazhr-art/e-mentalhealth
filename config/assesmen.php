<?php

/*
 * Konfigurasi skoring DASS-21. SATU-SATUNYA tempat rumus dan batas kategori.
 * Dipakai oleh App\Services\AssesmenScoring (API dan dashboard admin).
 * Sumber: Lovibond & Lovibond (1995). Lihat docs/DASS-21_Panduan_Skoring.md.
 */
return [
    // DASS-21 adalah versi pendek DASS-42, jadi skor subskala wajib dikali 2.
    'pengali' => 2,

    // Nomor butir (1..21) tiap subskala. Nama subskala mengikuti README (soal.kategori).
    'kunci' => [
        'depresi' => [3, 5, 10, 13, 16, 17, 21],
        'cemas'   => [2, 4, 7, 9, 15, 19, 20],
        'stres'   => [1, 6, 8, 11, 12, 14, 18],
    ],

    // Batas atas (<=) tiap kategori untuk skor akhir (sudah dikali 2):
    // [normal, ringan, sedang, berat]; selebihnya = sangat berat.
    'batas' => [
        'depresi' => [9, 13, 20, 27],
        'cemas'   => [7, 9, 14, 19],
        'stres'   => [14, 18, 25, 33],
    ],

    // Nama kolom skor di tabel hasil_assesmen (perhatikan ejaan skor_stress).
    'kolom_skor' => [
        'depresi' => 'skor_depresi',
        'cemas'   => 'skor_cemas',
        'stres'   => 'skor_stress',
    ],

    'label'         => ['Normal', 'Ringan', 'Sedang', 'Berat', 'Sangat berat'], // untuk tampilan
    'kode_kategori' => ['normal', 'ringan', 'sedang', 'berat', 'sangat_berat'], // untuk database

    // Indeks kategori (0 normal .. 4 sangat berat) mulai dari mana arahan konseling muncul.
    'ambang_konseling' => 3, // 3 = Berat

    // Nama subskala untuk tampilan.
    'label_subskala' => [
        'depresi' => 'Depresi',
        'cemas'   => 'Kecemasan',
        'stres'   => 'Stres',
    ],

    // Warna badge kategori di halaman admin (sama dengan palet dashboard).
    'warna_kategori' => [
        'normal'       => ['bg' => '#9ACD00', 'text' => '#1B1B1B'],
        'ringan'       => ['bg' => '#1A3FF0', 'text' => '#FFFFFF'],
        'sedang'       => ['bg' => '#EBA100', 'text' => '#1B1B1B'],
        'berat'        => ['bg' => '#E50000', 'text' => '#FFFFFF'],
        'sangat_berat' => ['bg' => '#700000', 'text' => '#FFFFFF'],
    ],

    // Penyebab utama: jika rata-rata skala seri dan pilihan langsung mahasiswa tidak menyelesaikan seri,
    // pakai urutan tetap ini (kategori lain di luar daftar menyusul menurut abjad).
    'urutan_penyebab' => ['tugas_akhir', 'magang', 'lainnya'],

    // Nama kategori penyebab untuk tampilan (kategori baru buatan admin memakai nama dari kodenya).
    'label_penyebab' => [
        'tugas_akhir' => 'Tugas Akhir',
        'magang'      => 'Magang',
        'lainnya'     => 'Lainnya',
    ],

    // Dashboard admin: khusus mahasiswa Jurusan Teknik Informatika, dipecah per prodi.
    // 'alias' = isi kolom pengguna.prodi yang dianggap prodi itu (huruf besar/kecil diabaikan).
    // Cek isi sebenarnya: php artisan tinker --execute="print_r(DB::table('pengguna')->where('role','user')->distinct()->pluck('prodi')->all());"
    'dashboard' => [
        'jurusan' => 'Teknik Informatika',
        'prodi' => [
            'teknik-informatika' => [
                'nama' => 'Teknik Informatika (D3)',
                'lengkap' => 'Teknik Informatika (D3)',
                'alias' => ['teknik informatika (d3)'],
            ],
            'teknologi-geomatika' => [
                'nama' => 'Teknologi Geomatika (D3)',
                'lengkap' => 'Teknologi Geomatika (D3)',
                'alias' => ['teknologi geomatika (d3)', 'teknologi geomatika'],
            ],
            'animasi' => [
                'nama' => 'Animasi (D4)',
                'lengkap' => 'Animasi (D4)',
                'alias' => ['animasi (d4)', 'animasi'],
            ],
            'rekayasa-keamanan-siber' => [
                'nama' => 'Rekayasa Keamanan Siber (D4)',
                'lengkap' => 'Rekayasa Keamanan Siber (D4)',
                'alias' => ['rekayasa keamanan siber (d4)', 'rekayasa keamanan siber'],
            ],
            'rekayasa-perangkat-lunak' => [
                'nama' => 'Rekayasa Perangkat Lunak (D4)',
                'lengkap' => 'Rekayasa Perangkat Lunak (D4)',
                'alias' => [
                    'rekayasa perangkat lunak (d4)',
                    'teknologi rekayasa perangkat lunak',
                    'trpl',
                ],
            ],
            'teknologi-permainan' => [
                'nama' => 'Teknologi Permainan (D4)',
                'lengkap' => 'Teknologi Permainan (D4)',
                'alias' => ['teknologi permainan (d4)', 'teknologi permainan'],
            ],
        ],

        // SEMENTARA, belum ada aturan dari dosen: ambang STATUS prodi berdasarkan persen kasus berat.
        'ambang_status' => ['perhatian' => 10, 'waspada' => 5],

        // Tren: jumlah kasus terindikasi N hari terakhir dibanding N hari sebelumnya.
        // Perubahan di bawah ambang (persen) dianggap "Stabil".
        'periode_tren_hari'  => 30,
        'ambang_tren_persen' => 10,
    ],

    // Masa berlaku token pengguna anonim (menit). Dipakai untuk mengisi soal penyebab.
    'token_menit' => 60,

    // Teks yang dikirim bersama soal ke aplikasi mobile (pilihan jawaban tetap untuk semua soal DASS).
    'instruksi' => 'Jawablah berdasarkan apa yang kamu alami selama satu minggu terakhir. Tidak ada jawaban benar atau salah.',
    'pilihan_jawaban' => [
        ['nilai' => 0, 'label' => 'Tidak Sesuai'],
        ['nilai' => 1, 'label' => 'Kadang Kadang'],
        ['nilai' => 2, 'label' => 'Lumayan Sering'],
        ['nilai' => 3, 'label' => 'Hampir Selalu'],
    ],
];
