<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import TataAdmin from '../../TataAdmin.vue';
import AturGambar from '../../AturGambar.vue';
import AturPersyaratan from '../../AturPersyaratan.vue';
import { tampilkan, tanya } from '../../dialog';

defineOptions({ layout: TataAdmin });
const props = defineProps({ api: Object, umum: Object, merek: Object, persyaratan: Array });

const gagal = (salah) => tampilkan({ ikon: 'error', judul: 'Belum tersimpan', teks: Object.values(salah)[0] });

const fApi = useForm({ url: props.api.url || '', kunci: '', sandi: '' });
const simpanApi = () => fApi.post('/admin/pengaturan/api', { preserveScroll: true, onSuccess: () => fApi.reset('kunci', 'sandi'), onError: gagal, onFinish: () => fApi.reset('sandi') });

const fUmum = useForm({ ...props.umum, kontak_wa: props.umum.kontak_wa || '', pengumuman: props.umum.pengumuman || '' });
const simpanUmum = async () => {
    if (fUmum.pemeliharaan && !props.umum.pemeliharaan && !await tanya('Tutup layanan pemohon?', 'Semua pemohon akan melihat halaman pemeliharaan sampai Anda membukanya lagi.', 'Tutup layanan')) return;
    fUmum.post('/admin/pengaturan/umum', { preserveScroll: true, onError: gagal });
};
</script>

<template>
    <Head title="Pengaturan" />
    <h1>Pengaturan</h1>

    <div class="mt-8 max-w-xl space-y-12">
        <form class="space-y-5" novalidate autocomplete="off" @submit.prevent="simpanApi">
            <div>
                <h2 class="text-lg font-bold">Koneksi API SINDEN</h2>
                <p class="mt-1 text-sm text-redup text-pretty">Buat kunci di SINDEN, menu Pengaturan lalu Integrasi API. Centang hanya "ADMINTEL: layanan pemohon".</p>
            </div>
            <div>
                <label for="url" class="label">Alamat API</label>
                <input id="url" v-model="fApi.url" type="url" inputmode="url" spellcheck="false" placeholder="https://sisinden.my.id/api/v1" class="isian" :aria-invalid="!!fApi.errors.url" />
                <p v-if="fApi.errors.url" class="pesan-salah">{{ fApi.errors.url }}</p>
            </div>
            <div>
                <label for="kunci" class="label">Kunci API</label>
                <input id="kunci" v-model="fApi.kunci" type="password" autocomplete="off" :placeholder="api.kunci ? `${api.kunci}… (tersimpan)` : 'snd_…'" class="isian" :aria-invalid="!!fApi.errors.kunci" />
                <p v-if="fApi.errors.kunci" class="pesan-salah">{{ fApi.errors.kunci }}</p>
                <p v-else-if="api.kunci" class="mt-1.5 text-sm text-redup">Kosongkan bila tidak diganti. Kunci tersimpan tidak bisa ditampilkan lagi.</p>
            </div>
            <div>
                <label for="sandi-api" class="label">Kata sandi Anda</label>
                <input id="sandi-api" v-model="fApi.sandi" type="password" autocomplete="current-password" class="isian" :aria-invalid="!!fApi.errors.sandi" />
                <p v-if="fApi.errors.sandi" class="pesan-salah">{{ fApi.errors.sandi }}</p>
            </div>
            <button type="submit" class="tombol" :disabled="fApi.processing">{{ fApi.processing ? 'Menguji koneksi…' : 'Uji dan simpan' }}</button>
        </form>

        <section class="space-y-6 border-t border-garis pt-10">
            <h2 class="text-lg font-bold">Logo</h2>
            <AturGambar jenis="logo" nama="Logo" keterangan="Tampil di kepala halaman dan halaman masuk. Paling baik PNG dengan latar transparan." :tersimpan="merek.logo" bawaan="/ikon.svg" />
            <AturGambar jenis="favicon" nama="Favicon" keterangan="Ikon kecil di tab browser. Bila tidak diisi, logo yang dipakai." :tersimpan="merek.favicon" :bawaan="merek.logo || '/ikon.svg'" />
        </section>

        <form class="space-y-5 border-t border-garis pt-10" novalidate @submit.prevent="simpanUmum">
            <h2 class="text-lg font-bold">Layanan pemohon</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div><label for="kn" class="label">Nama kontak petugas</label><input id="kn" v-model="fUmum.kontak_nama" type="text" maxlength="60" class="isian" /><p v-if="fUmum.errors.kontak_nama" class="pesan-salah">{{ fUmum.errors.kontak_nama }}</p></div>
                <div><label for="kw" class="label">WhatsApp petugas</label><input id="kw" v-model="fUmum.kontak_wa" type="text" inputmode="numeric" placeholder="6281234567890" class="isian" /><p v-if="fUmum.errors.kontak_wa" class="pesan-salah">{{ fUmum.errors.kontak_wa }}</p></div>
            </div>
            <div>
                <label for="pg" class="label">Pengumuman</label>
                <textarea id="pg" v-model="fUmum.pengumuman" rows="3" maxlength="300" class="isian" />
                <p class="mt-1.5 text-sm text-redup">Tampil di atas setiap halaman pemohon. Kosongkan bila tidak ada.</p>
            </div>
            <div class="max-w-48"><label for="jh" class="label">Simpan log pemohon (hari)</label><input id="jh" v-model.number="fUmum.jejak_hari" type="number" min="7" max="365" class="isian" /><p v-if="fUmum.errors.jejak_hari" class="pesan-salah">{{ fUmum.errors.jejak_hari }}</p></div>
            <label class="flex cursor-pointer items-start gap-3">
                <input v-model="fUmum.pemeliharaan" type="checkbox" role="switch" class="peer sr-only" />
                <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-[#9fb0bc] transition-colors peer-checked:bg-perlu peer-focus-visible:ring-3 peer-focus-visible:ring-laut/45 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5" aria-hidden="true" />
                <span><span class="block font-semibold">Tutup layanan sementara</span><span class="text-sm text-redup">Pemohon melihat halaman pemeliharaan. Panel admin tetap bisa dibuka.</span></span>
            </label>
            <button type="submit" class="tombol" :disabled="fUmum.processing">{{ fUmum.processing ? 'Menyimpan…' : 'Simpan pengaturan' }}</button>
        </form>

        <AturPersyaratan :daftar="persyaratan" />
    </div>
</template>
