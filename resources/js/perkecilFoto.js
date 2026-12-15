const SISI_MAKS = 2000;

/**
 * Perkecil foto di HP sebelum diunggah: hemat kuota, orientasi diluruskan, dan data lokasi tidak ikut terkirim.
 * Server tetap memeriksa dan membersihkan lagi. Mengembalikan berkas asli bila browser tidak mampu.
 */
export async function perkecilFoto(berkas) {
    try {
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
