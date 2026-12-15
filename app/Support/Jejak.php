<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Log akses tanpa data pribadi: nomor identitas dan IP hanya disimpan sebagai HMAC-SHA256. */
class Jejak
{
    public static function sidik(#[\SensitiveParameter] ?string $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }
        $kunci = (string) config('admintel.jejak_kunci') ?: hash_hmac('sha256', 'jejak-admintel-v1', (string) config('app.key'));

        return hash_hmac('sha256', $nilai, $kunci);
    }

    /** Nomor ditulis berbeda-beda ("22608/P", "22608"): samakan dulu supaya jejaknya bisa dirangkai. */
    public static function sidikNomor(#[\SensitiveParameter] string $nomor): ?string
    {
        return self::sidik(preg_replace('/\D/', '', $nomor) ?: strtoupper(trim($nomor)));
    }

    /** Pembaruan otomatis halaman. Hanya GET: masuk, kirim foto, dan review selalu tercatat walau penandanya dipalsukan. */
    public static function pantau(): bool
    {
        return request()->isMethod('get') && request()->hasHeader('X-Pantau');
    }

    public static function catat(string $aksi, string $hasil = 'ok', ?string $sidikNomor = null): void
    {
        if (self::pantau()) {
            return; // halaman memperbarui diri, bukan tindakan pemohon
        }
        try {
            DB::table('log_akses')->insert([
                'waktu' => now(),
                'aksi' => $aksi,
                'hasil' => substr($hasil, 0, 40),
                'nomor_hmac' => $sidikNomor ?? session('sidik'),
                'ip_hmac' => self::sidik(request()->ip()),
            ]);
        } catch (\Throwable $e) {
            Log::error('[JEJAK] gagal mencatat: ' . $e::class);
        }
    }
}
