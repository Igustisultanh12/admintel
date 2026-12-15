<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Pengaturan dari panel admin, tersimpan terenkripsi. Yang belum diatur memakai nilai .env (config/admintel.php). */
class Setelan
{
    public const KUNCI = ['sinden_url', 'sinden_kunci', 'kontak_nama', 'kontak_wa', 'pengumuman', 'pemeliharaan', 'jejak_hari', 'persyaratan', 'logo_versi', 'favicon_versi'];

    /** @var array<string, string>|null */
    private ?array $isi = null;

    public static function ambil(string $kunci): ?string
    {
        $nilai = app(self::class)->semua()[$kunci] ?? null;

        return $nilai ?? (($c = config("admintel.{$kunci}")) === null ? null : (string) $c);
    }

    public static function nyala(string $kunci): bool
    {
        return self::ambil($kunci) === '1';
    }

    /** Jenis permohonan beserta berkas yang harus disiapkan. @return list<array{nama: string, berkas: list<string>}> */
    public static function persyaratan(): array
    {
        return json_decode((string) self::ambil('persyaratan'), true) ?: [];
    }

    /** @param array<string, string> $nilai */
    public static function simpan(array $nilai): void
    {
        foreach (array_intersect_key($nilai, array_flip(self::KUNCI)) as $k => $v) {
            DB::table('pengaturan')->updateOrInsert(['kunci' => $k], ['nilai' => Crypt::encryptString($v)]);
        }
        app(self::class)->isi = null;
    }

    /** @return array<string, string> */
    private function semua(): array
    {
        if ($this->isi !== null) {
            return $this->isi;
        }
        try {
            return $this->isi = DB::table('pengaturan')->pluck('nilai', 'kunci')->map(fn ($v) => Crypt::decryptString($v))->all();
        } catch (\Throwable $e) {
            // Halaman galat pun memakai pengaturan ini, jadi jangan ikut gagal. Nilai .env dipakai.
            Log::error('[SETELAN] gagal dibaca: ' . $e::class);
            return $this->isi = [];
        }
    }
}
