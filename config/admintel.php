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
    'persyaratan' => json_encode([
        ['nama' => 'SC Nikah', 'berkas' => [
            'Surat pengantar dari Satuan / Satker',
            'Fotokopi SKCK dari kepolisian (calon istri, ayah/ibu mertua atau wali), 1 lembar',
            'Fotokopi akta cerai bagi yang duda / janda, 1 lembar',
            'Fotokopi surat kematian bagi orang tua yang meninggal, 1 lembar',
            'Fotokopi ijazah terakhir, 1 lembar',
            'Fotokopi akta kelahiran, 1 lembar',
            'Fotokopi KK dan KTP calon serta orang tua / wali nikah, 1 lembar',
            'Fotokopi surat keterangan izin orang tua, 1 lembar',
            'Fotokopi surat keterangan belum pernah nikah, 1 lembar',
            'Fotokopi surat kesanggupan calon istri / calon suami, 1 lembar',
            'Pasfoto 4x6 calon istri / calon suami background biru, 6 lembar',
        ]],
        ['nama' => 'Wali Nikah', 'berkas' => [
            'Surat pengantar dari Satuan / Satker',
            'Fotokopi KK',
            'Fotokopi surat nikah',
            'Fotokopi akta kelahiran anak yang akan menikah',
            'Pasfoto 4x6 background biru, 6 lembar',
        ]],
        ['nama' => 'Dik / Satgas', 'berkas' => [
            'Surat pengantar dari Satuan / Satker',
            'SP Dik / Satgas',
            'Pasfoto 4x6 background biru, 6 lembar',
        ]],
        ['nama' => 'DBAL / Kependudukan', 'berkas' => [
            'Surat pengantar dari Satuan / Satker, 1 lembar',
            'Fotokopi SIP, 1 lembar',
            'Fotokopi surat nikah, 1 lembar',
            'Fotokopi KK dinas, 1 lembar',
            'Fotokopi surat pindah, 1 lembar',
            'Fotokopi akta istri / anak, 1 lembar',
            'Pasfoto 4x6 background biru, 6 lembar',
        ]],
    ]),

    // Batasi panel /admin ke IP/rentang tertentu (pisah koma), mis. IP kantor. Kosong = dari mana saja.
    'admin_ip' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_IP', ''))))),

    // IP proxy yang dipercaya (pisah koma), mis. 127.0.0.1. Jangan "*": IP pemohon jadi bisa dipalsukan.
    'proxy' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
];
