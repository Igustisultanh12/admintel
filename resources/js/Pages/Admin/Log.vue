<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import TataAdmin from '../../TataAdmin.vue';
import { pakaiPantau } from '../../pantau';
import { tampilkan } from '../../dialog';
import { AKSI, HASIL, jam, warnaHasil } from '../../istilah';

defineOptions({ layout: TataAdmin });
pakaiPantau(15);
const props = defineProps({ jenis: String, saring: Object, log: Object });

const TAB = [['pemohon', 'Pemohon'], ['api', 'Panggilan API'], ['admin', 'Admin']];
const f = reactive({ hasil: props.saring.hasil || '', tanggal: props.saring.tanggal || '', semua: !!props.saring.semua, nomor: '' });
const terapkan = (lain = {}) => router.get(`/admin/log/${props.jenis}`,
    Object.fromEntries(Object.entries({ hasil: f.hasil, tanggal: f.tanggal, semua: f.semua ? 1 : '', jejak: props.saring.jejak, ...lain }).filter(([, v]) => v)), { preserveState: true, preserveScroll: true });
const cari = () => {
    if (!f.nomor.trim()) return tampilkan({ ikon: 'info', judul: 'Isi nomor pemohon', teks: 'NIK, NRP, NIP, atau NIM.' });
    router.post('/admin/log/cari', { nomor: f.nomor });
};
const PENTING = {
    pemohon: 'Kirim foto, foto mencurigakan yang ditolak, review dan koreksi data, pemohon yang terkunci, dan gangguan.',
    api: 'Panggilan yang mengalami gangguan.',
    admin: 'Masuk, percobaan yang ditolak, dan semua perubahan.',
};
const RUTIN = { pemohon: 'Tampilkan juga buka halaman dan keluar-masuk', api: 'Tampilkan juga panggilan yang lancar', admin: 'Tampilkan juga keluar dan pencarian' };
const kolom = computed(() => ({
    pemohon: ['Waktu', 'Aksi', 'Hasil', 'Jejak nomor', 'Jejak IP'],
    api: ['Waktu', 'Alamat', 'Hasil', 'Status', 'Lama'],
    admin: ['Waktu', 'Admin', 'Aksi', 'Hasil', 'Rincian', 'Jejak IP'],
})[props.jenis]);
</script>

<template>
    <Head title="Log" />
    <h1>Log</h1>
    <div class="mt-5 flex gap-1 overflow-x-auto" role="group" aria-label="Jenis log">
        <Link v-for="[k, n] in TAB" :key="k" @click="f.semua = false" :href="`/admin/log/${k}`" class="rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap transition-colors" :class="jenis === k ? 'bg-laut text-white' : 'text-redup hover:bg-kabut'" :aria-current="jenis === k ? 'page' : undefined">{{ n }}</Link>
    </div>

    <p class="mt-4 text-sm text-redup">{{ f.semua ? 'Menampilkan semua kejadian.' : PENTING[jenis] }}</p>

    <div class="mt-4 flex flex-wrap items-end gap-3">
        <div><label for="f-hasil" class="label">Hasil</label><select id="f-hasil" v-model="f.hasil" class="isian py-2" @change="terapkan()"><option value="">Semua</option><option value="baik">Berhasil</option><option value="gagal">Gagal atau ditolak</option></select></div>
        <div><label for="f-tanggal" class="label">Tanggal</label><input id="f-tanggal" v-model="f.tanggal" type="date" class="isian py-2" @change="terapkan()" /></div>
        <form v-if="jenis === 'pemohon'" class="flex items-end gap-2" autocomplete="off" @submit.prevent="cari">
            <div><label for="f-nomor" class="label">Cari nomor pemohon</label><input id="f-nomor" v-model="f.nomor" type="text" maxlength="50" class="isian py-2" /></div>
            <button type="submit" class="tombol-tepi min-h-0 px-4 py-2">Cari</button>
        </form>
    </div>
    <label class="mt-4 flex w-fit cursor-pointer items-center gap-2 text-sm"><input v-model="f.semua" type="checkbox" class="size-4 accent-laut" @change="terapkan()" />{{ RUTIN[jenis] }}</label>
    <p v-if="saring.jejak" class="mt-4 text-sm">Hanya menampilkan satu pemohon (jejak {{ saring.jejak.slice(0, 8) }}). <button type="button" class="tautan" @click="f.semua = false; terapkan({ jejak: '' })">Tampilkan semua pemohon</button></p>
    <p v-else-if="jenis === 'pemohon'" class="mt-4 max-w-2xl text-sm text-redup">Nomor dan IP pemohon tidak disimpan, hanya jejak acaknya. Jejak yang sama berarti orang atau alamat yang sama.</p>

    <p v-if="!log.data.length" class="mt-6 border-y border-garis py-10 text-center text-redup">{{ Object.keys(saring).length ? 'Tidak ada catatan yang cocok.' : 'Belum ada kejadian penting.' }}</p>
    <div v-else class="mt-5 overflow-x-auto">
        <table class="tabel">
            <thead><tr><th v-for="k in kolom" :key="k">{{ k }}</th></tr></thead>
            <tbody>
                <tr v-for="b in log.data" :key="b.id">
                    <td class="whitespace-nowrap text-redup">{{ jam(b.waktu) }}</td>
                    <td v-if="jenis === 'api'">{{ b.metode }} {{ b.jalur }}</td>
                    <td v-if="jenis === 'admin'">{{ b.admin || 'Tidak dikenal' }}</td>
                    <td v-if="jenis !== 'api'">{{ AKSI[b.aksi] || b.aksi }}</td>
                    <td class="font-semibold" :class="warnaHasil(b.hasil)">{{ HASIL[b.hasil] || b.hasil }}</td>
                    <template v-if="jenis === 'api'"><td class="tabular-nums">{{ b.status || '-' }}</td><td class="whitespace-nowrap tabular-nums">{{ b.durasi_ms.toLocaleString('id-ID') }} ms</td></template>
                    <td v-if="jenis === 'pemohon'"><button v-if="b.nomor_hmac" type="button" class="tautan" title="Lihat semua catatan pemohon ini" @click="f.semua = true; terapkan({ jejak: b.nomor_hmac })">{{ b.nomor_hmac.slice(0, 8) }}</button><template v-else>-</template></td>
                    <td v-if="jenis === 'admin'">{{ b.rincian || '-' }}</td>
                    <td v-if="jenis !== 'api'" class="text-redup">{{ b.ip || '-' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="log.prev_page_url || log.next_page_url" class="mt-5 flex gap-2">
        <Link v-if="log.prev_page_url" :href="log.prev_page_url" class="tombol-tepi min-h-0 px-4 py-2 text-sm">Lebih baru</Link>
        <Link v-if="log.next_page_url" :href="log.next_page_url" class="tombol-tepi min-h-0 px-4 py-2 text-sm">Lebih lama</Link>
    </div>
</template>
