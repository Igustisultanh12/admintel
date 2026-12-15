<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import TataAdmin from '../../TataAdmin.vue';
import { pakaiPantau } from '../../pantau';
import { tanya } from '../../dialog';
import { HASIL, jam, warnaHasil } from '../../istilah';

defineOptions({ layout: TataAdmin });
pakaiPantau(15);
defineProps({ daftar: { type: Array, required: true } });

const sibuk = ref(null);
const opsi = (a) => ({ preserveScroll: true, onStart: () => { sibuk.value = a.id; }, onFinish: () => { sibuk.value = null; } });
const kirim = (a) => router.post(`/admin/antrean/${a.id}/kirim`, {}, opsi(a));
const hapus = async (a) => {
    const teks = a.status === 'menunggu' ? 'Foto ini belum sampai ke SINDEN. Pemohon harus mengirim ulang.' : 'Hanya catatannya yang dihapus.';
    if (await tanya('Hapus dari antrean?', teks, 'Hapus')) router.delete(`/admin/antrean/${a.id}`, opsi(a));
};
</script>

<template>
    <Head title="Antrean foto" />
    <h1>Antrean foto</h1>
    <p class="mt-2 max-w-2xl text-redup text-pretty">Foto yang belum sampai ke SINDEN dicoba lagi otomatis selama 24 jam, lalu dihapus. Isi foto terenkripsi dan tidak bisa dilihat dari sini.</p>
    <p v-if="!daftar.length" class="mt-6 border-y border-garis py-10 text-center text-redup">Belum ada foto yang dikirim dalam 7 hari terakhir.</p>
    <div v-else class="mt-5 overflow-x-auto">
        <table class="tabel">
            <thead><tr><th>Dikirim pemohon</th><th>Permintaan foto</th><th>Status</th><th>Percobaan ulang</th><th><span class="sr-only">Tindakan</span></th></tr></thead>
            <tbody>
                <tr v-for="a in daftar" :key="a.id">
                    <td class="whitespace-nowrap text-redup">{{ jam(a.dibuat) }}</td>
                    <td>Nomor {{ a.permintaan }}</td>
                    <td><span class="font-semibold" :class="warnaHasil(a.status)">{{ HASIL[a.status] }}</span><span v-if="a.batas" class="block text-redup">Sampai {{ jam(a.batas) }}</span></td>
                    <td class="tabular-nums">{{ a.percobaan }}</td>
                    <td class="text-right whitespace-nowrap">
                        <button v-if="a.status === 'menunggu'" type="button" class="tautan mr-4" :disabled="sibuk === a.id" @click="kirim(a)">{{ sibuk === a.id ? 'Mengirim…' : 'Kirim sekarang' }}</button>
                        <button type="button" class="font-semibold text-salah hover:underline" :disabled="sibuk === a.id" @click="hapus(a)">Hapus</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
