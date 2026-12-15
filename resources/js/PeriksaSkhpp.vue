<script setup>
// Satu SKHPP: data yang akan tercetak, pernyataan "Sudah benar", atau koreksi per bagian.
import { nextTick, reactive, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { tampilkan, tanya } from './dialog';

const props = defineProps({ skhpp: { type: Object, required: true } });

const mengoreksi = ref(false);
const isian = reactive({}); // kunci => teks koreksi
const form = useForm({});

const tandai = async (kunci) => {
    if (kunci in isian) {
        delete isian[kunci];
        return;
    }
    isian[kunci] = '';
    await nextTick();
    document.getElementById(`koreksi-${props.skhpp.id}-${kunci}`)?.focus();
};
const batal = () => {
    Object.keys(isian).forEach((k) => delete isian[k]);
    mengoreksi.value = false;
};

const kirim = (data) => form.transform(() => ({ versi: props.skhpp.versi, ...data })).post(`/review-skhpp/${props.skhpp.id}`, {
    preserveScroll: true,
    onSuccess: batal,
    onError: (salah) => tampilkan({ ikon: 'error', judul: 'Belum terkirim', teks: Object.values(salah)[0] }),
});

const benar = async () => {
    if (await tanya('Semua data sudah benar?', 'Data ini akan tercetak di SKHPP Anda.', 'Ya, sudah benar')) kirim({ hasil: 'benar', koreksi: [] });
};
const koreksi = async () => {
    const daftar = Object.entries(isian).map(([kunci, isi]) => ({ kunci, isi: isi.trim() }));
    if (!daftar.length || daftar.some((k) => !k.isi)) {
        tampilkan({ ikon: 'info', judul: 'Koreksi belum lengkap', teks: daftar.length ? 'Tulis data yang benar untuk setiap bagian yang dipilih.' : 'Pilih bagian yang salah lebih dulu.' });
        return;
    }
    if (await tanya('Kirim koreksi?', `${daftar.length} bagian akan dikirim ke petugas untuk diperbaiki.`, 'Kirim koreksi')) kirim({ hasil: 'koreksi', koreksi: daftar });
};
const waktu = (iso) => new Date(iso).toLocaleString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <div v-if="skhpp.status === 'approved'" class="rounded-xl bg-kabut p-5">
        <p class="text-lg font-bold text-selesai">SKHPP sudah terbit</p>
        <p class="mt-1 text-sm text-redup">Nomor {{ skhpp.nomor_skhpp || 'belum tercatat' }}. Data tidak bisa dikoreksi lagi dari sini.</p>
    </div>
    <div v-else-if="!skhpp.bisa_ditinjau" class="rounded-xl bg-kabut p-5">
        <p class="text-lg font-bold text-laut">Sedang diperbaiki petugas</p>
        <p class="mt-1 text-sm text-redup">Anda bisa memeriksa lagi setelah petugas selesai.</p>
    </div>
    <div v-else-if="skhpp.tinjauan" class="rounded-xl bg-kabut p-5">
        <p class="text-lg font-bold" :class="skhpp.tinjauan === 'benar' ? 'text-selesai' : 'text-laut'">{{ skhpp.tinjauan === 'benar' ? 'Anda menyatakan data benar' : 'Koreksi Anda menunggu petugas' }}</p>
        <p v-if="skhpp.tinjauan_catatan" class="mt-2 text-sm whitespace-pre-line">{{ skhpp.tinjauan_catatan }}</p>
        <p class="mt-1 text-sm text-redup">Dikirim {{ waktu(skhpp.tinjauan_waktu) }}</p>
    </div>
    <p v-else class="text-redup text-pretty">{{ mengoreksi ? 'Pilih bagian yang salah, lalu tulis data yang benar.' : 'Data di bawah akan tercetak di SKHPP. Periksa ejaan nama, tanggal lahir, dan alamat.' }}</p>

    <dl class="mt-5 divide-y divide-garis border-y border-garis">
        <div v-for="b in skhpp.baris" :key="b.kunci" class="py-3.5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 sm:grid sm:flex-1 sm:grid-cols-[11rem_1fr]">
                    <dt class="text-sm text-redup sm:pt-0.5">{{ b.label }}</dt>
                    <dd class="font-medium break-words whitespace-pre-line">{{ b.isi || '-' }}</dd>
                </div>
                <button v-if="mengoreksi" type="button" class="-my-1 min-h-11 shrink-0 rounded-lg px-3 text-sm font-semibold" :aria-pressed="b.kunci in isian"
                    :class="b.kunci in isian ? 'text-redup hover:bg-kabut' : 'text-laut hover:bg-kabut'" @click="tandai(b.kunci)">{{ b.kunci in isian ? 'Batal' : 'Koreksi' }}</button>
            </div>
            <div v-if="b.kunci in isian" class="halaman mt-2">
                <label :for="`koreksi-${skhpp.id}-${b.kunci}`" class="label">{{ b.label }} yang benar</label>
                <textarea :id="`koreksi-${skhpp.id}-${b.kunci}`" v-model="isian[b.kunci]" rows="2" maxlength="500" class="isian" />
            </div>
        </div>
    </dl>

    <div v-if="skhpp.bisa_ditinjau" class="mt-6 flex flex-col gap-2.5 sm:flex-row">
        <template v-if="mengoreksi">
            <button type="button" class="tombol" :disabled="form.processing" @click="koreksi">{{ form.processing ? 'Mengirim…' : 'Kirim koreksi' }}</button>
            <button type="button" class="tombol-tepi" :disabled="form.processing" @click="batal">Batal</button>
        </template>
        <template v-else>
            <button v-if="skhpp.tinjauan !== 'benar'" type="button" class="tombol" :disabled="form.processing" @click="benar">{{ form.processing ? 'Mengirim…' : 'Sudah benar' }}</button>
            <button type="button" class="tombol-tepi" :disabled="form.processing" @click="mengoreksi = true">Ada yang salah</button>
        </template>
    </div>
</template>
