<script setup>
// Satu gambar merek (logo atau favicon): pratinjau, ganti, dan kembali ke bawaan.
import { onBeforeUnmount, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { tampilkan, tanya } from './dialog';

const props = defineProps({
    jenis: { type: String, required: true },
    nama: { type: String, required: true },
    keterangan: { type: String, required: true },
    tersimpan: { type: String, default: null }, // alamat gambar; null = bawaan
    bawaan: { type: String, required: true },
});
const form = useForm({ [props.jenis]: null });
const baru = ref(null);
const buang = () => {
    if (baru.value) URL.revokeObjectURL(baru.value);
    baru.value = null;
    form.reset();
};
onBeforeUnmount(buang);

const pilih = (e) => {
    const berkas = e.target.files[0];
    e.target.value = '';
    if (!berkas) return;
    if (!['image/png', 'image/jpeg', 'image/webp'].includes(berkas.type) || berkas.size > 2 * 1024 * 1024) {
        tampilkan({ ikon: 'error', judul: 'Gambar tidak bisa dipakai', teks: 'Pilih PNG, JPG, atau WebP, maksimal 2 MB.' });
        return;
    }
    buang();
    form[props.jenis] = berkas;
    baru.value = URL.createObjectURL(berkas);
};
const simpan = () => form.post(`/admin/pengaturan/merek/${props.jenis}`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: buang,
    onError: (salah) => tampilkan({ ikon: 'error', judul: 'Belum tersimpan', teks: Object.values(salah)[0] }),
});
const hapus = async () => {
    if (await tanya(`Kembalikan ${props.nama.toLowerCase()} bawaan?`, 'Gambar yang diunggah akan dihapus.', 'Kembalikan')) router.delete(`/admin/pengaturan/merek/${props.jenis}`, { preserveScroll: true });
};
</script>

<template>
    <div class="flex items-start gap-4">
        <div class="flex size-20 shrink-0 items-center justify-center rounded-xl border border-garis bg-white p-2.5">
            <img :key="baru || tersimpan" :src="baru || tersimpan || bawaan" :alt="`${nama} ${baru ? 'baru' : 'saat ini'}`" class="halaman size-full object-contain" />
        </div>
        <div class="min-w-0">
            <p class="font-semibold">{{ nama }}</p>
            <p class="text-sm text-redup text-pretty">{{ keterangan }}</p>
            <div class="mt-2.5 flex flex-wrap gap-2">
                <template v-if="baru">
                    <button type="button" class="tombol min-h-0 px-4 py-2 text-sm" :disabled="form.processing" @click="simpan">{{ form.processing ? 'Menyimpan…' : `Simpan ${nama.toLowerCase()}` }}</button>
                    <button type="button" class="tombol-tepi min-h-0 px-4 py-2 text-sm" :disabled="form.processing" @click="buang">Batal</button>
                </template>
                <template v-else>
                    <label class="tombol-tepi min-h-0 cursor-pointer px-4 py-2 text-sm focus-within:ring-2 focus-within:ring-laut">
                        Pilih gambar
                        <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" :aria-label="`Pilih ${nama.toLowerCase()}`" @change="pilih" />
                    </label>
                    <button v-if="tersimpan" type="button" class="px-2 py-2 text-sm font-semibold text-redup hover:text-tinta" @click="hapus">Pakai bawaan</button>
                </template>
            </div>
        </div>
    </div>
</template>
