<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { belumTerinput } from '../dialog';
import { pakaiPantau } from '../pantau';

const props = defineProps({ ringkasan: { type: Object, required: true } });
const r = computed(() => props.ringkasan);
pakaiPantau(15);

const BELUM = { teks: 'Belum terinput', warna: 'text-redup' };
const layanan = computed(() => [
    {
        nama: 'Tracking SC', alamat: '/tracking-sc', ada: !!r.value.sc, tahap: r.value.sc?.tahap, ket: 'Posisi pengajuan Security Clearance Anda',
        status: !r.value.sc ? BELUM : r.value.sc.tahap >= 10
            ? { teks: 'SC sudah terbit', warna: 'text-selesai' }
            : { teks: `Tahap ${r.value.sc.tahap} dari 10: ${r.value.sc.judul}`, warna: 'text-laut' },
    },
    {
        nama: 'Upload foto SKHPP', alamat: '/upload-foto', ada: !!r.value.foto, ket: 'Kirim pas foto untuk SKHPP',
        status: !r.value.foto ? BELUM : r.value.foto.menunggu
            ? { teks: 'Menunggu foto Anda', warna: 'text-perlu' }
            : { teks: r.value.foto.oleh === 'petugas' ? 'Foto sudah diunggah Petugas' : 'Foto sudah diterima', warna: 'text-selesai' },
    },
    {
        nama: 'Review data SKHPP', alamat: '/review-skhpp', ada: !!r.value.skhpp, ket: 'Periksa data sebelum SKHPP terbit',
        status: !r.value.skhpp ? BELUM : r.value.skhpp.status === 'approved' ? { teks: 'SKHPP sudah terbit', warna: 'text-selesai' }
            : r.value.skhpp.status !== 'pending' ? { teks: 'Sedang diperbaiki petugas', warna: 'text-laut' }
            : r.value.skhpp.tinjauan === 'benar' ? { teks: 'Anda menyatakan data benar', warna: 'text-selesai' }
            : r.value.skhpp.tinjauan === 'koreksi' ? { teks: 'Koreksi Anda menunggu petugas', warna: 'text-laut' }
            : { teks: 'Belum Anda periksa', warna: 'text-perlu' },
    },
]);

const buka = (l) => (l.ada ? router.visit(l.alamat) : belumTerinput());
</script>

<template>
    <Head title="Beranda" />
    <p class="text-redup">Selamat datang,</p>
    <h1>{{ ringkasan.nama }}</h1>

    <ul class="berurutan mt-8 divide-y divide-garis border-y border-garis">
        <li v-for="(l, i) in layanan" :key="l.alamat" :style="{ '--i': i }">
            <button type="button" class="group flex w-full items-center justify-between gap-4 py-6 text-left" @click="buka(l)">
                <span class="min-w-0">
                    <span class="block text-lg font-bold group-hover:text-laut">{{ l.nama }}</span>
                    <span class="mt-0.5 block text-sm text-redup">{{ l.ket }}</span>
                    <span class="mt-2 block text-sm font-semibold" :class="l.status.warna">{{ l.status.teks }}</span>
                    <span v-if="l.tahap" class="mt-2.5 flex max-w-56 gap-1" aria-hidden="true">
                        <span v-for="n in 10" :key="n" class="h-1.5 flex-1 overflow-hidden rounded-full bg-garis"><span v-if="n <= l.tahap" class="ruas block size-full rounded-full" :class="l.tahap === 10 ? 'bg-selesai' : 'bg-laut'" :style="{ '--i': n }" /></span>
                    </span>
                </span>
                <svg viewBox="0 0 20 20" class="size-5 shrink-0 text-redup transition-transform duration-200 group-hover:translate-x-1.5 group-hover:text-laut" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m8 4 6 6-6 6" /></svg>
            </button>
        </li>
    </ul>
</template>
