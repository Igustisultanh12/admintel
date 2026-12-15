// Data di halaman diperbarui sendiri tanpa refresh: berkala selama halaman terlihat, dan seketika saat tab dibuka lagi.
import { onBeforeUnmount, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';

let berjalan = false;
/** Pembaruan otomatis yang gagal (jaringan putus sebentar) tidak perlu mengganggu dengan dialog; dicoba lagi nanti. */
export const sedangPantau = () => berjalan;

export function pakaiPantau(detik) {
    let pewaktu;
    const perbarui = () => {
        if (document.hidden || berjalan) return;
        router.reload({
            // Dibaca server: tidak dihitung sebagai aktivitas dan tidak dicatat di log.
            headers: { 'X-Pantau': '1' },
            showProgress: false,
            onStart: () => { berjalan = true; },
            onFinish: () => { setTimeout(() => { berjalan = false; }); }, // setelah penangan galat selesai
        });
    };
    onMounted(() => {
        pewaktu = setInterval(perbarui, detik * 1000);
        document.addEventListener('visibilitychange', perbarui);
    });
    onBeforeUnmount(() => {
        clearInterval(pewaktu);
        document.removeEventListener('visibilitychange', perbarui);
    });
}
