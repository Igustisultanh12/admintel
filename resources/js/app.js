import '@fontsource-variable/plus-jakarta-sans';
import 'sweetalert2/dist/sweetalert2.css';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import Tata from './Tata.vue';
import { tampilkan } from './dialog';
import { sedangPantau } from './pantau';

const halaman = import.meta.glob('./Pages/*.vue', { eager: true });
const admin = import.meta.glob('./Pages/Admin/*.vue'); // dimuat hanya saat dibuka; pemohon tidak mengunduhnya

createInertiaApp({
    title: (judul) => (judul ? `${judul} | ADMINTEL` : 'ADMINTEL'),
    resolve: async (nama) => {
        const jalur = `./Pages/${nama}.vue`;
        const h = halaman[jalur] ?? await admin[jalur]();
        h.default.layout ??= Tata;
        return h;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
        tampilkan(props.initialPage.props.dialog);
    },
    progress: { color: '#0b5d7e', delay: 150 },
});

router.on('success', (e) => {
    const { dialog, ikon } = e.detail.page.props;
    const tautan = document.getElementById('ikon');
    if (ikon && tautan.getAttribute('href') !== ikon) tautan.href = ikon; // admin baru mengganti favicon
    tampilkan(dialog);
});

// Jaringan HP putus di tengah jalan: beri tahu, jangan diam saja.
router.on('exception', (e) => {
    e.preventDefault();
    if (sedangPantau()) return;
    tampilkan({ ikon: 'error', judul: 'Tidak tersambung', teks: 'Periksa koneksi internet Anda, lalu coba lagi.' });
});
router.on('invalid', (e) => {
    e.preventDefault();
    if (sedangPantau()) return;
    tampilkan({ ikon: 'error', judul: 'Layanan sedang gangguan', teks: 'Coba lagi beberapa saat lagi.' });
});
