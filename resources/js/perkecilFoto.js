const SISI_MAKS = 2000;

// Samakan dengan app/Support/PemindaiFoto.php.
const MENCURIGAKAN = [
    /<\?php|__HALT_COMPILER|eval\s?\(\s?(?:\$_|base64_decode|gzinflate|str_rot13)|\$_(?:GET|POST|REQUEST|COOKIE|SERVER)\s?\[/i,
    /<script[\s>]|<!doctype html|<html[\s>]|<iframe[\s>]|javascript:[a-z]/i,
    /This program cannot be run in DOS mode|\x7fELF[\x01\x02][\x01\x02]\x01|#!\/(?:usr\/)?bin\//,
    /PK\x03\x04[\x0a-\x3f]\x00[\x00-\xff]{2}[\x00\x08]\x00|Rar!\x1a\x07|7z\xbc\xaf\x27\x1c/,
    /%PDF-\d\.\d/,
];
const mencurigakan = async (berkas) => {
    // Satu byte menjadi satu huruf, supaya pola byte di atas berlaku (TextDecoder 'latin1' mengubah byte 0x80-0x9f).
    const b = new Uint8Array(await berkas.arrayBuffer());
    let teks = '';
    for (let i = 0; i < b.length; i += 32768) teks += String.fromCharCode(...b.subarray(i, i + 32768));
    return MENCURIGAKAN.some((pola) => pola.test(teks));
};

/**
 * Perkecil foto di HP sebelum diunggah: hemat kuota, orientasi diluruskan, dan data lokasi tidak ikut terkirim.
 * Server tetap memeriksa dan membersihkan lagi. Mengembalikan berkas asli bila browser tidak mampu.
 */
export async function perkecilFoto(berkas) {
    try {
        // Dikirim apa adanya supaya server yang menolak dan mencatatnya, bukan dibersihkan diam-diam di sini.
        if (await mencurigakan(berkas)) return berkas;
        const gambar = await createImageBitmap(berkas, { imageOrientation: 'from-image' });
        const skala = Math.min(1, SISI_MAKS / Math.max(gambar.width, gambar.height));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.round(gambar.width * skala);
        kanvas.height = Math.round(gambar.height * skala);
        const k = kanvas.getContext('2d');
        k.fillStyle = '#fff';
        k.fillRect(0, 0, kanvas.width, kanvas.height);
        k.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        gambar.close();
        const blob = await new Promise((selesai) => kanvas.toBlob(selesai, 'image/jpeg', 0.92));
        return blob ? new File([blob], 'foto.jpg', { type: 'image/jpeg' }) : berkas;
    } catch {
        return berkas;
    }
}
