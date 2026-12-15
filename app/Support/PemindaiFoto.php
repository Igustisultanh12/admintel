<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Mencari kode atau berkas lain yang disamarkan sebagai foto, sebelum foto dibuka.
 *
 * Ini lapisan pertama. Foto yang lolos tetap digambar ulang oleh OlahFoto, jadi berkas asli pemohon tidak pernah
 * diteruskan ke SINDEN. Data tambahan yang wajar (EXIF, XMP, video "motion photo") tidak dianggap mencurigakan.
 *
 * Pola sengaja panjang: potongan 3-4 byte bisa muncul kebetulan di foto biasa. Samakan dengan resources/js/perkecilFoto.js.
 */
class PemindaiFoto
{
    private const POLA = [
        'kode_php' => '/<\?php|__HALT_COMPILER|eval\s?\(\s?(?:\$_|base64_decode|gzinflate|str_rot13)|\$_(?:GET|POST|REQUEST|COOKIE|SERVER)\s?\[/i',
        'skrip_web' => '/<script[\s>]|<!doctype html|<html[\s>]|<iframe[\s>]|javascript:[a-z]/i',
        'program' => '/This program cannot be run in DOS mode|\x7fELF[\x01\x02][\x01\x02]\x01|#!\/(?:usr\/)?bin\//',
        'arsip' => '/PK\x03\x04[\x0a-\x3f]\x00[\x00-\xff]{2}[\x00\x08]\x00|Rar!\x1a\x07|7z\xbc\xaf\x27\x1c/',
        'dokumen' => '/%PDF-\d\.\d/',
    ];
    private const NAMA = '/\.(?:php\d?|phtml|phar|pht|exe|bat|cmd|com|sh|js|jar|html?|svg|aspx?|jsp|py|pl|cgi)(?:\.|$)/i';

    /** @return string|null jenis temuan, atau null bila bersih */
    public static function temuan(UploadedFile $file): ?string
    {
        if (preg_match(self::NAMA, $file->getClientOriginalName())) {
            return 'nama_berkas';
        }
        $isi = (string) file_get_contents($file->getRealPath());
        foreach (self::POLA as $jenis => $pola) {
            $cocok = preg_match($pola, $isi);
            // false = mesin pola gagal (mis. batas backtrack): anggap mencurigakan, jangan diloloskan.
            if ($cocok !== 0) {
                return $jenis;
            }
        }

        return null;
    }
}
