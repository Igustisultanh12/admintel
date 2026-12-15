<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { tampilkan, tutupDialog } from '../dialog';
import { pakaiPantau } from '../pantau';

const props = defineProps({ kode: { type: Number, required: true }, judul: String, teks: String });
const isi = computed(() => (props.judul ? [props.judul, props.teks] : null) || ({
    403: ['Halaman ini tidak bisa dibuka', 'Kembali ke halaman awal untuk melanjutkan.'],
    404: ['Halaman tidak ditemukan', 'Alamatnya mungkin salah ketik. Kembali ke halaman awal.'],
})[props.kode] || ['Layanan sedang gangguan', 'Data Anda aman. Coba lagi beberapa saat lagi.']);
// Layanan pulih: halaman yang dituju terbuka sendiri.
if (props.kode >= 500) pakaiPantau(15);
onBeforeUnmount(tutupDialog);
const muatUlang = () => window.location.reload();

onMounted(() => tampilkan({ ikon: props.judul ? 'info' : 'error', judul: isi.value[0], teks: isi.value[1] }));
</script>

<template>
    <Head :title="isi[0]" />
    <h1>{{ isi[0] }}</h1>
    <p class="mt-3 text-redup whitespace-pre-line">{{ isi[1] }}</p>
    <div class="mt-7 flex flex-wrap gap-2.5">
        <button v-if="kode >= 500" type="button" class="tombol" @click="muatUlang">Coba lagi</button>
        <Link href="/" :class="kode >= 500 ? 'tombol-tepi' : 'tombol'">Ke halaman awal</Link>
    </div>
</template>
