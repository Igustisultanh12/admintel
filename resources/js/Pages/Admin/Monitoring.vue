<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import TataAdmin from '../../TataAdmin.vue';
import GrafikJam from '../../GrafikJam.vue';
import { pakaiPantau } from '../../pantau';
import { HASIL, jam } from '../../istilah';

defineOptions({ layout: TataAdmin });
const props = defineProps({ api: Object, perJam: Array, hariIni: Object, antrean: Object, gangguan: Array, server: Object, diperbarui: String });

const memeriksa = ref(false);
const periksa = () => router.post('/admin/periksa-api', {}, { preserveScroll: true, onStart: () => { memeriksa.value = true; }, onFinish: () => { memeriksa.value = false; } });

pakaiPantau(15);

const berlaku = computed(() => props.api.berlaku_sampai && new Date(props.api.berlaku_sampai));
const peringatan = computed(() => [
    props.hariIni.mencurigakan && [`${props.hariIni.mencurigakan} berkas mencurigakan ditolak hari ini.`, 'Berkasnya tidak disimpan dan tidak dikirim ke SINDEN. Lihat pengirimnya di Log.'],
    props.api.terhubung && !props.api.siap && ['Kunci API tidak punya hak "ADMINTEL: layanan pemohon".', 'Centang hak itu di SINDEN, menu Integrasi API.'],
    props.api.hak_lebih?.length && ['Kunci API punya hak berlebih: ' + props.api.hak_lebih.join(', ') + '.', 'Hak itu bisa membuka data semua orang. Hapus centangnya di SINDEN.'],
    berlaku.value && berlaku.value - Date.now() < 14 * 864e5 && [`Kunci API berakhir ${berlaku.value.toLocaleDateString('id-ID', { dateStyle: 'long' })}.`, 'Buat kunci baru di SINDEN, lalu pasang di Pengaturan.'],
    !props.server.jadwal_jalan && ['Jadwal otomatis tidak berjalan.', 'Foto yang tertunda tidak akan terkirim ulang. Periksa cron schedule:run di server.'],
    props.server.disk_gb !== null && props.server.disk_gb < 2 && [`Sisa ruang server tinggal ${props.server.disk_gb} GB.`, 'Kosongkan ruang supaya foto bisa tersimpan.'],
    !props.server.exif && ['Ekstensi PHP exif belum terpasang.', 'Foto dari sebagian HP bisa tampil miring. Pasang di pengaturan PHP server.'],
    props.server.debug && ['Mode debug menyala.', 'Isi APP_DEBUG=false di .env sebelum dipakai pemohon.'],
    !props.server.https && ['Alamat aplikasi belum HTTPS.', 'Isi APP_URL dengan alamat https:// sebelum dipakai pemohon.'],
].filter(Boolean));
const angka = computed(() => [
    ['Berhasil masuk', props.hariIni.masuk], ['Gagal masuk', props.hariIni.ditolak], ['Foto terkirim', props.hariIni.foto], ['Data direview', props.hariIni.review],
]);
</script>

<template>
    <Head title="Monitoring" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1>Monitoring</h1>
        <p class="text-sm text-redup">Diperbarui {{ jam(diperbarui) }}</p>
    </div>

    <section class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-4 rounded-xl bg-kabut p-5" aria-live="polite">
        <span class="lampu relative size-4 shrink-0 rounded-full" :class="api.terhubung ? 'bg-selesai text-selesai' : 'bg-salah text-salah'" aria-hidden="true" />
        <div class="min-w-0 flex-1">
            <p class="text-lg font-bold">{{ api.terhubung ? 'SINDEN tersambung' : 'SINDEN tidak tersambung' }}</p>
            <p class="text-sm text-redup">{{ api.terhubung ? `Menjawab dalam ${api.ms} ms sebagai "${api.klien}"` : (HASIL[api.sebab] || api.sebab) }}</p>
        </div>
        <button type="button" class="tombol-tepi min-h-11 w-full py-2 text-sm sm:w-auto" :disabled="memeriksa" @click="periksa">{{ memeriksa ? 'Memeriksa…' : 'Periksa sekarang' }}</button>
    </section>

    <ul v-if="peringatan.length" class="mt-4 space-y-2">
        <li v-for="[judul, saran] in peringatan" :key="judul" class="flex gap-3 rounded-xl border border-[#e6c48d] bg-[#fdf6ea] px-4 py-3 text-sm">
            <svg viewBox="0 0 20 20" class="mt-0.5 size-4 shrink-0 text-perlu" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3 2 17h16zM10 8.500v3.500M10 14.500v.01" /></svg>
            <span><strong>{{ judul }}</strong> {{ saran }}</span>
        </li>
    </ul>

    <section class="mt-9">
        <h2 class="font-bold">Pemohon hari ini</h2>
        <dl class="mt-3 grid grid-cols-2 gap-y-5 border-y border-garis py-5 sm:grid-cols-4">
            <div v-for="[nama, n] in angka" :key="nama"><dt class="text-sm text-redup">{{ nama }}</dt><dd class="mt-1 text-3xl font-bold tabular-nums">{{ n.toLocaleString('id-ID') }}</dd></div>
        </dl>
        <p v-if="antrean.menunggu || antrean.gagal" class="mt-3 text-sm">Foto belum sampai ke SINDEN: {{ antrean.menunggu }} menunggu, {{ antrean.gagal }} gagal. <Link href="/admin/antrean" class="tautan">Buka antrean</Link></p>
    </section>

    <div class="mt-10 grid gap-10 lg:grid-cols-2">
        <GrafikJam judul="Panggilan ke API SINDEN, 24 jam" :data="perJam" :seri="[{ kunci: 'berhasil', nama: 'Dijawab', warna: '#1681ab' }, { kunci: 'gangguan', nama: 'Gangguan', warna: '#c9433a' }]" />
        <GrafikJam judul="Rata-rata waktu jawab, 24 jam" satuan="ms" :data="perJam" :seri="[{ kunci: 'ms', nama: 'Waktu jawab', warna: '#1681ab' }]" />
    </div>

    <section class="mt-10">
        <h2 class="font-bold">Gangguan API terakhir</h2>
        <p v-if="!gangguan.length" class="mt-2 text-sm text-redup">Tidak ada gangguan tercatat dalam 30 hari terakhir.</p>
        <ul v-else class="mt-2 divide-y divide-garis border-y border-garis text-sm">
            <li v-for="g in gangguan" :key="g.id" class="flex flex-wrap justify-between gap-x-4 py-2.5"><span><strong class="text-salah">{{ HASIL[g.hasil] || g.hasil }}</strong> saat membuka {{ g.jalur }}</span><span class="text-redup">{{ jam(g.waktu) }}</span></li>
        </ul>
    </section>
</template>
