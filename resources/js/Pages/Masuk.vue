<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Sonar from '../Sonar.vue';
import { pakaiPantau } from '../pantau';
import { tampilkan } from '../dialog';

const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

pakaiPantau(30); // pengumuman, kontak, dan pemeliharaan

const form = useForm({ nomor: '', tanggal_lahir: '' });
const lahir = reactive({ hari: '', bulan: '', tahun: '' });

/** "YYYY-MM-DD", atau '' bila belum lengkap atau bukan tanggal yang ada (mis. 31 Februari). */
const tanggal = computed(() => {
    const [h, b, t] = [lahir.hari, lahir.bulan, lahir.tahun].map(Number);
    if (!h || !b || t < 1900) return '';
    const d = new Date(Date.UTC(t, b - 1, h));
    return d.getUTCMonth() === b - 1 && d < new Date() ? d.toISOString().slice(0, 10) : '';
});

const masuk = () => {
    form.clearErrors();
    if (!form.nomor.trim() || !tanggal.value) {
        tampilkan({ ikon: 'info', judul: 'Data belum lengkap', teks: !form.nomor.trim() ? 'Isi NIK, NRP, NIP, atau NIM Anda.' : 'Isi tanggal lahir dengan benar.' });
        return;
    }
    form.tanggal_lahir = tanggal.value;
    form.post('/masuk');
};
</script>

<template>
    <Head title="Masuk" />
    <div class="grid items-stretch gap-8 lg:grid-cols-[minmax(0,26rem)_1fr] lg:gap-16">
        <Sonar :mencari="form.processing" class="h-40 lg:order-2 lg:h-auto lg:min-h-[34rem]" />
        <div>
            <h1>Cek SC dan SKHPP Anda</h1>
            <p class="mt-3 text-redup text-pretty">Lacak pengajuan SC, kirim pas foto, dan periksa data SKHPP sebelum terbit.</p>

            <form class="mt-8 space-y-6" novalidate autocomplete="off" @submit.prevent="masuk">
                <div>
                    <label for="nomor" class="label">NIK, NRP, NIP, atau NIM</label>
                    <input id="nomor" v-model="form.nomor" type="text" maxlength="50" autocapitalize="characters" spellcheck="false" class="isian"
                        :aria-invalid="!!form.errors.nomor" :aria-describedby="form.errors.nomor ? 'salah-nomor' : undefined" />
                    <p v-if="form.errors.nomor" id="salah-nomor" class="pesan-salah">{{ form.errors.nomor }}</p>
                </div>

                <fieldset>
                    <legend class="label">Tanggal lahir</legend>
                    <div class="grid grid-cols-[4.5rem_1fr_5.5rem] gap-2">
                        <input v-model="lahir.hari" type="text" inputmode="numeric" maxlength="2" placeholder="Tgl" aria-label="Tanggal" class="isian" />
                        <select v-model="lahir.bulan" aria-label="Bulan" class="isian" :class="{ 'text-[#7b8c99]': !lahir.bulan }">
                            <option value="" disabled>Bulan</option>
                            <option v-for="(b, i) in BULAN" :key="b" :value="i + 1" class="text-tinta">{{ b }}</option>
                        </select>
                        <input v-model="lahir.tahun" type="text" inputmode="numeric" maxlength="4" placeholder="Tahun" aria-label="Tahun" class="isian" />
                    </div>
                    <p v-if="form.errors.tanggal_lahir" class="pesan-salah">{{ form.errors.tanggal_lahir }}</p>
                </fieldset>

                <button type="submit" class="tombol w-full" :disabled="form.processing">{{ form.processing ? 'Memeriksa data…' : 'Masuk' }}</button>
            </form>

            <div class="mt-8 border-t border-garis pt-5">
                <p class="text-sm text-redup text-pretty">Baru akan mengajukan? Lihat dulu berkas yang harus disiapkan.</p>
                <Link href="/persyaratan" class="tombol-tepi mt-3 w-full">Persyaratan</Link>
            </div>

            <p class="mt-6 text-sm text-redup text-pretty">Punya QR atau link dari petugas? Pindai QR dengan kamera HP untuk langsung mengunggah foto, tanpa mengisi nomor.</p>
        </div>
    </div>
</template>
