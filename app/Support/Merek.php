<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Logo dan favicon yang diatur admin. Selalu digambar ulang menjadi PNG: isi sisipan terbuang, dan SVG
 * (yang bisa berisi skrip) tidak diterima. Tanpa unggahan, lambang bawaan dipakai.
 */
class Merek
{
    public const JENIS = ['logo', 'favicon'];
    private const SISI = ['logo' => 512, 'favicon' => 192];
    private const PIKSEL_MAKS = 25_000_000;

    public static function simpan(string $jenis, UploadedFile $file): void
    {
        $png = self::gambarUlang($file, $jenis);
        Storage::disk('local')->put(self::berkas($jenis), $png) || throw new \RuntimeException('Gambar gagal disimpan.');
        Setelan::simpan(["{$jenis}_versi" => substr(hash('sha256', $png), 0, 12)]);
    }

    public static function hapus(string $jenis): void
    {
        Setelan::simpan(["{$jenis}_versi" => '']);
        Storage::disk('local')->delete(self::berkas($jenis));
    }

    /** Alamat gambar, atau null bila memakai bawaan. Versi ikut berganti, jadi browser tidak menampilkan yang lama. */
    public static function url(string $jenis): ?string
    {
        $versi = Setelan::ambil("{$jenis}_versi");

        return $versi ? "/merek/{$jenis}?v={$versi}" : null;
    }

    /** Favicon sendiri, kalau tidak ada memakai logo, kalau tidak ada juga memakai bawaan. */
    public static function ikon(): string
    {
        return self::url('favicon') ?? self::url('logo') ?? '/ikon.svg';
    }

    public static function isi(string $jenis): ?string
    {
        return self::url($jenis) ? Storage::disk('local')->get(self::berkas($jenis)) : null;
    }

    private static function berkas(string $jenis): string
    {
        return "merek/{$jenis}.png";
    }

    private static function gambarUlang(UploadedFile $file, string $jenis): string
    {
        $jalur = $file->getRealPath();
        $ukuran = @getimagesize($jalur);
        if (!$ukuran || $ukuran[0] * $ukuran[1] > self::PIKSEL_MAKS) {
            throw ValidationException::withMessages([$jenis => 'Gambar tidak bisa dibaca atau terlalu besar.']);
        }
        ini_set('memory_limit', '384M');
        $asal = @imagecreatefromstring((string) file_get_contents($jalur));
        if (!$asal) {
            throw ValidationException::withMessages([$jenis => 'Gambar rusak. Pilih berkas lain.']);
        }
        [$l, $t] = [imagesx($asal), imagesy($asal)];
        $sisi = self::SISI[$jenis];
        $skala = min(1, $sisi / max($l, $t));
        [$lb, $tb] = [max(1, (int) round($l * $skala)), max(1, (int) round($t * $skala))];
        // Favicon harus persegi: sisanya dibiarkan transparan. Logo mengikuti bentuk aslinya.
        [$lk, $tk] = $jenis === 'favicon' ? [max($lb, $tb), max($lb, $tb)] : [$lb, $tb];

        $baru = imagecreatetruecolor($lk, $tk);
        imagealphablending($baru, false);
        imagesavealpha($baru, true);
        imagefill($baru, 0, 0, imagecolorallocatealpha($baru, 0, 0, 0, 127));
        imagecopyresampled($baru, $asal, intdiv($lk - $lb, 2), intdiv($tk - $tb, 2), 0, 0, $lb, $tb, $l, $t);
        ob_start();
        imagepng($baru, null, 9);

        return (string) ob_get_clean();
    }
}
