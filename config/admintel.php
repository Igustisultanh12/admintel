<?php

return [
    // API SINDEN. Kunci dibuat Admin SINDEN di Pengaturan > Integrasi API, cukup dengan hak "ADMINTEL: layanan pemohon".
    'sinden_url' => rtrim((string) env('SINDEN_API_URL', ''), '/'),
    'sinden_kunci' => env('SINDEN_API_KEY'),

    // Kunci HMAC-SHA256 untuk nomor identitas & IP di log. Kosong = diturunkan dari APP_KEY.
    'jejak_kunci' => env('JEJAK_KEY'),
    'jejak_hari' => 90,

    // Ditampilkan sebagai "Hubungi petugas". Nomor format 62812...
    'kontak_nama' => env('KONTAK_NAMA', 'Petugas SKHPP'),
    'kontak_wa' => preg_replace('/\D/', '', (string) env('KONTAK_WA', '')),

    // Diatur lewat /admin/pengaturan.
    'pengumuman' => null,
    'pemeliharaan' => '0',

    // Batasi panel /admin ke IP/rentang tertentu (pisah koma), mis. IP kantor. Kosong = dari mana saja.
    'admin_ip' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_IP', ''))))),

    // IP proxy yang dipercaya (pisah koma), mis. 127.0.0.1. Jangan "*": IP pemohon jadi bisa dipalsukan.
    'proxy' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
];
