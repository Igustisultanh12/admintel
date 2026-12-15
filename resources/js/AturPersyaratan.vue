<script setup>
import { useForm } from '@inertiajs/vue3';
import { tampilkan, tanya } from './dialog';

const props = defineProps({ daftar: { type: Array, required: true } });
const form = useForm({ daftar: props.daftar.map((p) => ({ nama: p.nama, teks: p.berkas.join('\n') })) });

const tambah = () => form.daftar.push({ nama: '', teks: '' });
const hapus = async (i) => {
    const p = form.daftar[i];
    if ((p.nama || p.teks) && !await tanya('Hapus permohonan ini?', `"${p.nama || 'Tanpa nama'}" hilang dari daftar setelah Anda menekan Simpan persyaratan.`, 'Hapus')) return;
    form.daftar.splice(i, 1);
};
const simpan = () => form
    .transform((d) => ({ daftar: d.daftar.map((p) => ({ nama: p.nama, berkas: p.teks.split('\n').map((b) => b.trim()).filter(Boolean) })) }))
    .post('/admin/pengaturan/persyaratan', {
        preserveScroll: true,
        onError: (salah) => tampilkan({ ikon: 'error', judul: 'Belum tersimpan', teks: Object.values(salah)[0] }),
    });
</script>

<template>
    <form class="space-y-5 border-t border-garis pt-10" novalidate @submit.prevent="simpan">
        <div>
            <h2 class="text-lg font-bold">Persyaratan permohonan</h2>
            <p class="mt-1 text-sm text-redup text-pretty">Dibuka pemohon lewat tombol Persyaratan di halaman masuk. Tulis satu berkas per baris, nomornya dibuat otomatis.</p>
        </div>
        <fieldset v-for="(p, i) in form.daftar" :key="i" class="space-y-4 rounded-xl border border-garis p-4">
            <legend class="sr-only">Permohonan {{ i + 1 }}</legend>
            <div>
                <div class="flex items-center justify-between">
                    <label :for="`ps-nama-${i}`" class="label">Jenis permohonan</label>
                    <button type="button" class="-mt-1.5 rounded-lg px-2 py-1 text-sm font-semibold text-salah hover:bg-kabut" :aria-label="`Hapus permohonan ${p.nama || i + 1}`" @click="hapus(i)">Hapus</button>
                </div>
                <input :id="`ps-nama-${i}`" v-model="p.nama" type="text" maxlength="80" class="isian" :aria-invalid="!!form.errors[`daftar.${i}.nama`]" />
            </div>
            <div>
                <label :for="`ps-berkas-${i}`" class="label">Berkas yang disiapkan</label>
                <textarea :id="`ps-berkas-${i}`" v-model="p.teks" :rows="Math.max(3, p.teks.split('\n').length)" class="isian" :aria-invalid="!!form.errors[`daftar.${i}.berkas`]" />
            </div>
        </fieldset>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="tombol-tepi" :disabled="form.daftar.length >= 20" @click="tambah">Tambah permohonan</button>
            <button type="submit" class="tombol" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : 'Simpan persyaratan' }}</button>
        </div>
    </form>
</template>
