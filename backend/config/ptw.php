<?php

// Butir checklist wajib per jenis izin. Harus sama dengan PERMIT_TYPES di app.js.
return [
    'types' => [
        'general' => ['LOTO terpasang', 'APD lengkap sesuai risiko', 'Area kerja dibatasi dan diberi rambu', 'Toolbox meeting telah dilakukan'],
        'hot_work' => ['Area bebas material mudah terbakar (radius 10 m)', 'APAR siap di lokasi', 'Fire watch ditugaskan', 'Uji gas dilakukan', 'APD las / tahan api lengkap'],
        'confined_space' => ['Uji atmosfer (O2, LEL, H2S) lolos', 'Ventilasi terpasang', 'Standby man di luar', 'Prosedur penyelamatan siap', 'Isolasi energi / LOTO terpasang'],
        'height' => ['Full body harness terpasang', 'Titik jangkar diperiksa', 'Scaffold / platform bersertifikat', 'Area bawah dibatasi', 'Kondisi cuaca aman'],
        'electrical' => ['LOTO terpasang dan diverifikasi', 'Tegangan nol terukur', 'APD listrik lengkap', 'Alat kerja terisolasi', 'Petugas listrik kompeten'],
        'excavation' => ['Utilitas bawah tanah diidentifikasi', 'Penahan dinding galian terpasang', 'Barikade dan rambu dipasang', 'Akses keluar / tangga tersedia', 'APD lengkap'],
    ],
];
