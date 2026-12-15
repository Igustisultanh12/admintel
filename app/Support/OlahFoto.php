<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Foto pemohon digambar ulang menjadi JPEG baru: lokasi GPS, data kamera, dan isi sisipan ikut terbuang,
 * orientasi HP diluruskan, dan ukurannya diperkecil.
 */
class OlahFoto
{
    private const SISI_MAKS = 1600;
    private const SISI_MIN = 300;
    /** Batas piksel sebelum dibuka, agar gambar "bom" tidak menghabiskan memori. Browser sudah memperkecil lebih dulu. */
    private const PIKSEL_MAKS = 25_000_000;

    public static function bersihkan(UploadedFile $file, string $isian): string
    {
        $jalur = $file->getRealPath();
        $ukuran = @getimagesize($jalur);
        if (!$ukuran || !in_array($ukuran[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            self::tolak($isian, 'Berkas harus berupa foto JPG atau PNG.');
        }
        if ($ukuran[0] * $ukuran[1] > self::PIKSEL_MAKS) {
            self::tolak($isian, 'Resolusi foto terlalu besar. Pilih foto lain.');
        }
        if (min($ukuran[0], $ukuran[1]) < self::SISI_MIN) {
            self::tolak($isian, 'Foto terlalu kecil. Pakai foto minimal 300 x 300 piksel.');
        }
        ini_set('memory_limit', '384M');

        $asal = $ukuran[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($jalur) : @imagecreatefrompng($jalur);
        if (!$asal) {
            self::tolak($isian, 'Foto rusak dan tidak bisa dibuka. Pilih foto lain.');
        }

        [$l, $t] = [imagesx($asal), imagesy($asal)];
        $skala = min(1, self::SISI_MAKS / max($l, $t));
        [$lb, $tb] = [max(1, (int) round($l * $skala)), max(1, (int) round($t * $skala))];
        $baru = imagecreatetruecolor($lb, $tb);
        imagefill($baru, 0, 0, imagecolorallocate($baru, 255, 255, 255)); // PNG transparan jadi putih, bukan hitam
        imagecopyresampled($baru, $asal, 0, 0, 0, 0, $lb, $tb, $l, $t);
        $baru = self::luruskan($baru, $ukuran[2] === IMAGETYPE_JPEG ? self::orientasi($jalur) : 1);

        ob_start();
        imagejpeg($baru, null, 90);

        return (string) ob_get_clean();
    }

    /** Tanpa ekstensi exif foto tetap diterima: browser pemohon umumnya sudah meluruskannya sebelum mengirim. */
    private static function orientasi(string $jalur): int
    {
        return function_exists('exif_read_data') ? (int) (@exif_read_data($jalur)['Orientation'] ?? 1) : 1;
    }

    private static function luruskan(\GdImage $g, int $orientasi): \GdImage
    {
        if (in_array($orientasi, [2, 4, 5, 7], true)) {
            imageflip($g, in_array($orientasi, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }
        $putar = match ($orientasi) {
            3 => 180,
            6, 7 => 270,
            5, 8 => 90,
            default => 0,
        };

        return $putar ? imagerotate($g, $putar, 0) : $g;
    }

    private static function tolak(string $isian, string $pesan): never
    {
        throw ValidationException::withMessages([$isian => $pesan]);
    }
}
