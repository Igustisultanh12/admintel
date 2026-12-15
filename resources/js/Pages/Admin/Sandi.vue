<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import TataAdmin from '../../TataAdmin.vue';
import { tampilkan } from '../../dialog';

defineOptions({ layout: TataAdmin });
const wajib = usePage().props.admin.harus_ganti_sandi;
const form = useForm({ sandi_lama: '', sandi_baru: '', sandi_baru_confirmation: '' });
const ISIAN = [['sandi_lama', wajib ? 'Kata sandi sementara' : 'Kata sandi sekarang', 'current-password'], ['sandi_baru', 'Kata sandi baru', 'new-password'], ['sandi_baru_confirmation', 'Ulangi kata sandi baru', 'new-password']];
const simpan = () => form.post('/admin/sandi', { onError: (salah) => tampilkan({ ikon: 'error', judul: 'Belum diganti', teks: Object.values(salah)[0] }) });
</script>

<template>
    <Head title="Ganti kata sandi" />
    <div class="max-w-sm">
        <h1>{{ wajib ? 'Buat kata sandi Anda' : 'Ganti kata sandi' }}</h1>
        <p class="mt-2 text-redup">Minimal 12 karakter, berisi huruf besar, huruf kecil, dan angka.</p>
        <form class="mt-7 space-y-5" novalidate @submit.prevent="simpan">
            <div v-for="[k, n, isi] in ISIAN" :key="k">
                <label :for="k" class="label">{{ n }}</label>
                <input :id="k" v-model="form[k]" type="password" :autocomplete="isi" class="isian" :aria-invalid="!!form.errors[k]" />
                <p v-if="form.errors[k]" class="pesan-salah">{{ form.errors[k] }}</p>
            </div>
            <button type="submit" class="tombol w-full" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : 'Simpan kata sandi' }}</button>
        </form>
    </div>
</template>
