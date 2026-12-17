<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import KembaliBeranda from '../KembaliBeranda.vue';
import KirimFoto from '../KirimFoto.vue';
import { pakaiPantau } from '../pantau';

defineProps({ permintaan: { type: Array, required: true } });
const page = usePage();

const STATUS = {
    terkirim: { judul: 'Foto sudah diterima', teks: 'Anda tidak perlu mengirim foto lagi. Petugas akan menghubungi bila foto perlu diganti.', warna: 'text-selesai' },
    petugas: { judul: 'Foto sudah diunggah Petugas', teks: 'Anda tidak perlu mengirim foto. Petugas akan menghubungi bila foto perlu diganti.', warna: 'text-selesai' },
    menunggu: { judul: 'Foto sedang dikirim', teks: 'Foto tersimpan terenkripsi dan dikirim otomatis ke petugas. Anda boleh menutup halaman ini.', warna: 'text-laut' },
};
const ALASAN = {
    gagal: 'Pengiriman sebelumnya gagal. Kirim ulang foto Anda.',
    ulang: 'Petugas meminta foto baru. Kirim foto yang lebih jelas.',
};

pakaiPantau(15);
</script>

<template>
    <Head title="Upload foto SKHPP" />
    <KembaliBeranda v-if="!page.props.dariQr" />
    <h1>Upload foto SKHPP</h1>

    <section v-for="p in permintaan" :key="p.id" class="mt-6 border-t border-garis pt-6 first-of-type:border-0 first-of-type:pt-0">
        <p class="text-redup">Atas nama <span class="font-semibold text-tinta">{{ p.nama }}</span></p>

        <div v-if="STATUS[p.status]" class="mt-5 rounded-xl bg-kabut p-5" role="status">
            <p class="text-lg font-bold" :class="STATUS[p.status].warna">{{ STATUS[p.status].judul }}</p>
            <p class="mt-1 text-sm text-redup text-pretty">{{ STATUS[p.status].teks }}</p>
        </div>

        <template v-else>
            <p v-if="ALASAN[p.status]" class="mt-4 font-semibold text-perlu">{{ ALASAN[p.status] }}</p>
            <ul class="mt-4 mb-7 list-disc space-y-1 pl-5 text-sm text-redup marker:text-garis">
                <li>Wajah menghadap depan dan terlihat jelas</li>
                <li>Pakai latar polos, tanpa kacamata hitam</li>
                <li>Foto JPG atau PNG</li>
            </ul>
            <KirimFoto :permintaan="p" />
        </template>
    </section>

    <p v-if="page.props.dariQr" class="mt-10 border-t border-garis pt-5 text-sm text-redup">
        Ingin melacak SC atau memeriksa data SKHPP? <Link href="/" class="tautan">Masuk dengan nomor identitas</Link>
    </p>
</template>
