import { onBeforeUnmount, onMounted } from 'vue';

const PERISTIWA = ['pointerdown', 'keydown', 'scroll'];

/** Jalankan `selesai` bila tidak ada aktivitas selama `menit()` menit (0 = tidak dihitung). */
export function pakaiDiam(menit, selesai) {
    let terakhir = Date.now();
    let pewaktu;
    const catat = () => { terakhir = Date.now(); };
    const periksa = () => {
        if (menit() && Date.now() - terakhir > menit() * 60_000) {
            catat();
            selesai();
        }
    };
    onMounted(() => {
        PERISTIWA.forEach((p) => window.addEventListener(p, catat, { passive: true }));
        document.addEventListener('visibilitychange', periksa);
        pewaktu = setInterval(periksa, 15_000);
    });
    onBeforeUnmount(() => {
        PERISTIWA.forEach((p) => window.removeEventListener(p, catat));
        document.removeEventListener('visibilitychange', periksa);
        clearInterval(pewaktu);
    });
}
