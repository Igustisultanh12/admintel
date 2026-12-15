<script setup>
// Medan titik yang menyala saat dilewati gelombang sonar. Sentuh atau klik untuk memancarkan gelombang sendiri.
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const props = defineProps({ mencari: { type: Boolean, default: false } }); // true = sedang memeriksa data: gelombang lebih rapat

const kanvas = ref(null);
const diam = window.matchMedia('(prefers-reduced-motion: reduce)');
const JARAK = 22;
const LAJU = 150; // piksel per detik
const UMUR = 4.2; // detik

let k, lebar = 0, tinggi = 0, bingkai = 0, pancarTerakhir = 0, gerakTerakhir = 0, terlihat = true;
let gelombang = [];
const sekarang = () => performance.now() / 1000;
const pusat = () => ({ x: lebar / 2, y: tinggi / 2 });

const pancar = (x, y, kuat = 1) => {
    gelombang.push({ x, y, kuat, mulai: sekarang() });
    if (gelombang.length > 8) gelombang.shift();
};

const gambar = () => {
    const t = sekarang();
    gelombang = gelombang.filter((g) => t - g.mulai < UMUR);
    k.clearRect(0, 0, lebar, tinggi);

    for (const g of gelombang) {
        const umur = t - g.mulai;
        k.beginPath();
        k.arc(g.x, g.y, umur * LAJU, 0, Math.PI * 2);
        k.strokeStyle = `rgba(255,255,255,${0.32 * g.kuat * (1 - umur / UMUR)})`;
        k.lineWidth = 1.5;
        k.stroke();
    }
    for (let y = JARAK / 2; y < tinggi; y += JARAK) {
        for (let x = JARAK / 2; x < lebar; x += JARAK) {
            let nyala = 0;
            for (const g of gelombang) {
                const umur = t - g.mulai;
                const selisih = umur * LAJU - Math.hypot(x - g.x, y - g.y);
                // Menyala tepat saat muka gelombang lewat, lalu meredup di belakangnya.
                if (selisih > 0 && selisih < 130) nyala = Math.max(nyala, (1 - selisih / 130) * (1 - umur / UMUR) * g.kuat);
            }
            k.beginPath();
            k.arc(x, y, 1.3 + nyala * 2.4, 0, Math.PI * 2);
            k.fillStyle = `rgba(255,255,255,${0.2 + nyala * 0.8})`;
            k.fill();
        }
    }
};

const putar = () => {
    const t = sekarang();
    if (t - pancarTerakhir > (props.mencari ? 0.7 : 3.4)) {
        pancarTerakhir = t;
        pancar(pusat().x, pusat().y);
    }
    gambar();
    bingkai = requestAnimationFrame(putar);
};
const atur = () => {
    cancelAnimationFrame(bingkai);
    if (!k) return;
    if (diam.matches || !terlihat || document.hidden) gambar();
    else bingkai = requestAnimationFrame(putar);
};

const ukur = () => {
    const kotak = kanvas.value.getBoundingClientRect();
    const rasio = Math.min(window.devicePixelRatio || 1, 2);
    [lebar, tinggi] = [kotak.width, kotak.height];
    kanvas.value.width = Math.round(lebar * rasio);
    kanvas.value.height = Math.round(tinggi * rasio);
    k.setTransform(rasio, 0, 0, rasio, 0, 0);
    gambar();
};
const titik = (e) => {
    const kotak = kanvas.value.getBoundingClientRect();
    return [e.clientX - kotak.left, e.clientY - kotak.top];
};
const sentuh = (e) => !diam.matches && pancar(...titik(e), 1);
const gerak = (e) => {
    if (diam.matches || e.pointerType !== 'mouse' || sekarang() - gerakTerakhir < 0.35) return;
    gerakTerakhir = sekarang();
    pancar(...titik(e), 0.4);
};

let pengukur, pengintai;
onMounted(() => {
    k = kanvas.value.getContext('2d');
    pengukur = new ResizeObserver(ukur);
    pengukur.observe(kanvas.value);
    pengintai = new IntersectionObserver(([e]) => { terlihat = e.isIntersecting; atur(); });
    pengintai.observe(kanvas.value);
    document.addEventListener('visibilitychange', atur);
    diam.addEventListener('change', atur);
});
onBeforeUnmount(() => {
    cancelAnimationFrame(bingkai);
    pengukur?.disconnect();
    pengintai?.disconnect();
    document.removeEventListener('visibilitychange', atur);
    diam.removeEventListener('change', atur);
});
watch(() => props.mencari, () => { pancarTerakhir = 0; });
</script>

<template>
    <div class="relative overflow-hidden rounded-2xl bg-laut" aria-hidden="true" @pointerdown="sentuh" @pointermove="gerak">
        <canvas ref="kanvas" class="absolute inset-0 size-full" />
        <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
            <img v-if="page.props.logo" :src="page.props.logo" alt="" class="h-[82%] max-w-[70%] object-contain drop-shadow-[0_6px_16px_rgb(4_30_42/0.45)] lg:h-64" />
            <svg v-else viewBox="0 0 32 32" class="size-16 lg:size-24">
                <path d="M16 2 28 7v9c0 7-5 11.6-12 14C9 27.6 4 23 4 16V7z" fill="#fff" />
                <path d="M9 17.5c2.3-2 4.7-2 7 0s4.7 2 7 0M9 12.5c2.3-2 4.7-2 7 0s4.7 2 7 0" fill="none" stroke="#0b5d7e" stroke-width="2.2" stroke-linecap="round" class="ombak" />
            </svg>
        </div>
    </div>
</template>
