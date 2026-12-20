<?php

// Butir checklist per jenis izin. type: check | number (min,max,unit) | text.
// Frontend mengambil ini lewat GET /api/permit-types, jadi cukup diubah di sini.
return [
    'types' => [
        'general' => ['label' => 'Umum', 'items' => [
            ['key' => 'loto', 'label' => 'LOTO terpasang', 'type' => 'check'],
            ['key' => 'loto_tag', 'label' => 'Nomor gembok / tag LOTO', 'type' => 'text'],
            ['key' => 'apd', 'label' => 'APD lengkap sesuai risiko', 'type' => 'check'],
            ['key' => 'area', 'label' => 'Area kerja dibatasi dan diberi rambu', 'type' => 'check'],
            ['key' => 'toolbox', 'label' => 'Toolbox meeting telah dilakukan', 'type' => 'check'],
        ]],
        'hot_work' => ['label' => 'Kerja Panas (Hot Work)', 'items' => [
            ['key' => 'area_clear', 'label' => 'Area bebas material mudah terbakar (radius 10 m)', 'type' => 'check'],
            ['key' => 'gas_lel', 'label' => 'Hasil uji gas mudah terbakar', 'type' => 'number', 'min' => 0, 'max' => 10, 'unit' => '% LEL'],
            ['key' => 'apar', 'label' => 'APAR siap di lokasi', 'type' => 'check'],
            ['key' => 'fire_watch', 'label' => 'Nama petugas fire watch', 'type' => 'text'],
            ['key' => 'apd', 'label' => 'APD las / tahan api lengkap', 'type' => 'check'],
        ]],
        'confined_space' => ['label' => 'Ruang Terbatas', 'items' => [
            ['key' => 'o2', 'label' => 'Kadar oksigen (O2)', 'type' => 'number', 'min' => 19.5, 'max' => 23.5, 'unit' => '%'],
            ['key' => 'lel', 'label' => 'Gas mudah terbakar', 'type' => 'number', 'min' => 0, 'max' => 10, 'unit' => '% LEL'],
            ['key' => 'h2s', 'label' => 'Kadar H2S', 'type' => 'number', 'min' => 0, 'max' => 10, 'unit' => 'ppm'],
            ['key' => 'ventilation', 'label' => 'Ventilasi terpasang', 'type' => 'check'],
            ['key' => 'standby', 'label' => 'Nama standby man di luar', 'type' => 'text'],
            ['key' => 'rescue', 'label' => 'Prosedur penyelamatan siap', 'type' => 'check'],
            ['key' => 'loto_tag', 'label' => 'Nomor gembok / tag LOTO', 'type' => 'text'],
        ]],
        'height' => ['label' => 'Kerja di Ketinggian', 'items' => [
            ['key' => 'harness', 'label' => 'Nomor seri full body harness', 'type' => 'text'],
            ['key' => 'anchor', 'label' => 'Titik jangkar diperiksa', 'type' => 'check'],
            ['key' => 'scaffold_tag', 'label' => 'Nomor tag inspeksi scaffold / platform', 'type' => 'text'],
            ['key' => 'area_below', 'label' => 'Area bawah dibatasi', 'type' => 'check'],
            ['key' => 'weather', 'label' => 'Kondisi cuaca aman', 'type' => 'check'],
        ]],
        'electrical' => ['label' => 'Pekerjaan Listrik', 'items' => [
            ['key' => 'loto_tag', 'label' => 'Nomor gembok / tag LOTO', 'type' => 'text'],
            ['key' => 'voltage', 'label' => 'Tegangan terukur setelah isolasi', 'type' => 'number', 'min' => 0, 'max' => 1, 'unit' => 'V'],
            ['key' => 'apd', 'label' => 'APD listrik lengkap', 'type' => 'check'],
            ['key' => 'tools', 'label' => 'Alat kerja terisolasi', 'type' => 'check'],
            ['key' => 'competent', 'label' => 'Nama petugas listrik kompeten', 'type' => 'text'],
        ]],
        'excavation' => ['label' => 'Penggalian', 'items' => [
            ['key' => 'utilities', 'label' => 'Utilitas bawah tanah diidentifikasi', 'type' => 'check'],
            ['key' => 'shoring', 'label' => 'Penahan dinding galian terpasang', 'type' => 'check'],
            ['key' => 'barricade', 'label' => 'Barikade dan rambu dipasang', 'type' => 'check'],
            ['key' => 'access', 'label' => 'Akses keluar / tangga tersedia', 'type' => 'check'],
            ['key' => 'apd', 'label' => 'APD lengkap', 'type' => 'check'],
        ]],
    ],

    // Koordinat lokasi kerja untuk verifikasi GPS saat mulai kerja (isi di .env; kosong = jarak tidak dicek).
    'site' => ['lat' => env('PTW_SITE_LAT'), 'lng' => env('PTW_SITE_LNG'), 'radius_m' => (int) env('PTW_SITE_RADIUS', 300)],

    // Izin yang disetujui lebih dari N jam sebelum dimulai harus diverifikasi ulang.
    'start_window_hours' => (int) env('PTW_START_WINDOW_HOURS', 12),
];
