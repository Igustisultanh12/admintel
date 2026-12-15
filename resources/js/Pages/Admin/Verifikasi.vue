<script setup>
import { nextTick, onMounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import QrcodeVue from 'qrcode.vue';
import { tampilkan } from '../../dialog';

defineProps({ pasang: { type: Object, default: null } }); // { rahasia, qr } saat pertama kali

const form = useForm({ kode: '' });
const isian = ref(null);
onMounted(() => isian.value?.focus());

const kirim = () => form.post('/admin/verifikasi', {
    onError: async (salah) => {
        form.reset('kode');
        await tampilkan({ ikon: 'error', judul: 'Kode belum cocok', teks: salah.kode });
        nextTick(() => isian.value?.focus());
    },
});
const ketik = () => {
    form.kode = form.kode.replace(/\D/g, '').slice(0, 6);
    if (form.kode.length === 6 && !form.processing) kirim();
};
</script>

<template>
    <Head title="Google Authenticator" />
    <div class="mx-auto max-w-sm">
        <h1>{{ pasang ? 'Pasang Google Authenticator' : 'Kode Google Authenticator' }}</h1>
        <template v-if="pasang">
            <ol class="mt-4 list-decimal space-y-1.5 pl-5 text-redup">
                <li>Buka aplikasi Google Authenticator di HP.</li>
                <li>Ketuk tanda tambah, lalu pilih Pindai kode QR.</li>
                <li>Pindai gambar ini.</li>
            </ol>
            <div class="mt-5 inline-block rounded-xl border border-garis p-4"><QrcodeVue :value="pasang.qr" :size="190" level="M" render-as="svg" /></div>
            <details class="mt-3 text-sm text-redup"><summary class="cursor-pointer hover:text-tinta">Tidak bisa memindai?</summary>
                <p class="mt-2">Pilih Masukkan kunci penyiapan, lalu ketik:</p>
                <p class="mt-1 font-semibold break-all text-tinta">{{ pasang.rahasia.match(/.{1,4}/g).join(' ') }}</p>
            </details>
        </template>
        <p v-else class="mt-2 text-redup">Buka Google Authenticator di HP dan ketik kode untuk ADMINTEL.</p>

        <form class="mt-6" @submit.prevent="kirim">
            <label for="kode" class="label">Kode 6 angka</label>
            <input id="kode" ref="isian" v-model="form.kode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" class="isian text-center text-2xl font-bold tracking-[0.4em]" @input="ketik" />
            <button type="submit" class="tombol mt-5 w-full" :disabled="form.processing || form.kode.length < 6">{{ form.processing ? 'Memeriksa…' : 'Masuk' }}</button>
        </form>
        <p class="mt-5 text-sm"><Link href="/admin/masuk" class="tautan">Pakai akun lain</Link></p>
    </div>
</template>
