<script setup>
// Pilih, lihat, lalu kirim foto untuk satu permintaan (satu foto, atau dua untuk pernikahan).
import { onBeforeUnmount, reactive, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { tampilkan, tanya } from './dialog';
import { perkecilFoto } from './perkecilFoto';

const props = defineProps({ permintaan: { type: Object, required: true } });

const form = useForm({ foto_1: null, foto_2: null });
const pratinjau = reactive({});
const menyiapkan = ref(null);
const kolom = (i) => `foto_${i + 1}`;

const seret = ref(null);
const lepas = (e, k) => {
    seret.value = null;
    terima(e.dataTransfer.files[0], k);
};
const pilih = (e, k) => {
    const berkas = e.target.files[0];
    e.target.value = '';
    terima(berkas, k);
};
const terima = async (berkas, k) => {
    if (!berkas) return;
    if (!/^image\//.test(berkas.type) && !/\.(jpe?g|png|heic)$/i.test(berkas.name)) {
        tampilkan({ ikon: 'error', judul: 'Berkas bukan foto', teks: 'Pilih foto JPG atau PNG.' });
        return;
    }
    menyiapkan.value = k;
    form[k] = await perkecilFoto(berkas);
    form.clearErrors(k);
    if (pratinjau[k]) URL.revokeObjectURL(pratinjau[k]);
    pratinjau[k] = URL.createObjectURL(form[k]);
    menyiapkan.value = null;
};
onBeforeUnmount(() => Object.values(pratinjau).forEach(URL.revokeObjectURL));

const kirim = async () => {
    const kosong = props.permintaan.label.find((_, i) => !form[kolom(i)]);
    if (kosong) {
        tampilkan({ ikon: 'info', judul: 'Foto belum dipilih', teks: `Pilih dulu: ${kosong}.` });
        return;
    }
    if (!await tanya('Kirim foto ini?', 'Pastikan wajah terlihat jelas. Setelah terkirim, foto hanya bisa diganti lewat petugas.', 'Kirim foto')) return;
    form.post(`/upload-foto/${props.permintaan.id}`, {
        forceFormData: true,
        preserveScroll: true,
        onError: (salah) => tampilkan({ ikon: 'error', judul: 'Foto belum terkirim', teks: Object.values(salah)[0] }),
    });
};
</script>

<template>
    <form @submit.prevent="kirim">
        <div class="grid gap-6" :class="{ 'sm:grid-cols-2': permintaan.label.length > 1 }">
            <div v-for="(l, i) in permintaan.label" :key="l">
                <p class="label">{{ l }}</p>
                <div class="relative flex aspect-[3/4] w-full max-w-60 items-center justify-center overflow-hidden rounded-xl border bg-kabut transition-colors"
                    :class="[seret === kolom(i) ? 'border-laut ring-2 ring-laut' : 'border-garis', { pindai: menyiapkan === kolom(i) || (form.processing && pratinjau[kolom(i)]) }]"
                    @dragover.prevent="seret = kolom(i)" @dragleave="seret = null" @drop.prevent="lepas($event, kolom(i))">
                    <img v-if="pratinjau[kolom(i)]" :src="pratinjau[kolom(i)]" :alt="`Pratinjau ${l}`" class="size-full object-cover" :key="pratinjau[kolom(i)]" />
                    <template v-else>
                        <svg viewBox="0 0 120 160" class="absolute inset-0 size-full text-[#9fb0bc]" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="5 5" aria-hidden="true"><ellipse cx="60" cy="62" rx="27" ry="35" /><path d="M12 160c2-34 22-48 48-48s46 14 48 48" /></svg>
                        <p class="absolute inset-x-0 bottom-5 text-center text-sm text-redup">{{ menyiapkan === kolom(i) ? 'Menyiapkan foto…' : seret === kolom(i) ? 'Lepaskan foto di sini' : 'Belum ada foto' }}</p>
                    </template>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <label class="tombol-tepi min-h-11 px-4 py-2 text-sm focus-within:ring-2 focus-within:ring-laut">
                        {{ pratinjau[kolom(i)] ? 'Ganti foto' : 'Pilih foto' }}
                        <input type="file" accept="image/jpeg,image/png" class="sr-only" :aria-label="`Pilih ${l}`" @change="pilih($event, kolom(i))" />
                    </label>
                    <label class="tombol-tepi min-h-11 px-4 py-2 text-sm focus-within:ring-2 focus-within:ring-laut pointer-fine:hidden">
                        Buka kamera
                        <input type="file" accept="image/jpeg,image/png" capture="environment" class="sr-only" :aria-label="`Ambil ${l} dengan kamera`" @change="pilih($event, kolom(i))" />
                    </label>
                </div>
                <p v-if="form.errors[kolom(i)]" class="pesan-salah">{{ form.errors[kolom(i)] }}</p>
            </div>
        </div>
        <div v-if="form.processing" class="mt-6 h-1.5 overflow-hidden rounded-full bg-garis" aria-hidden="true"><div class="h-full rounded-full bg-laut transition-[width] duration-300" :style="{ width: `${form.progress?.percentage ?? 0}%` }" /></div>
        <button type="submit" class="tombol mt-8 w-full sm:w-auto" :disabled="form.processing || !!menyiapkan">
            {{ form.processing ? `Mengirim foto… ${form.progress?.percentage ?? 0}%` : 'Kirim foto' }}
        </button>
    </form>
</template>
