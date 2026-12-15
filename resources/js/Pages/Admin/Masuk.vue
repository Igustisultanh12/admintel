<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { tampilkan } from '../../dialog';

const form = useForm({ username: '', sandi: '' });
const masuk = () => form.post('/admin/masuk', {
    onError: (salah) => tampilkan({ ikon: 'error', judul: 'Belum bisa masuk', teks: Object.values(salah)[0] }),
    onFinish: () => form.reset('sandi'),
});
</script>

<template>
    <Head title="Masuk admin" />
    <div class="mx-auto max-w-sm">
        <h1>Masuk admin</h1>
        <p class="mt-2 text-redup">Siapkan Google Authenticator untuk langkah berikutnya.</p>
        <form class="mt-8 space-y-5" novalidate @submit.prevent="masuk">
            <div>
                <label for="username" class="label">Nama pengguna</label>
                <input id="username" v-model="form.username" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" class="isian" :aria-invalid="!!form.errors.username" />
            </div>
            <div>
                <label for="sandi" class="label">Kata sandi</label>
                <input id="sandi" v-model="form.sandi" type="password" autocomplete="current-password" class="isian" :aria-invalid="!!form.errors.username" />
            </div>
            <button type="submit" class="tombol w-full" :disabled="form.processing">{{ form.processing ? 'Memeriksa…' : 'Lanjut' }}</button>
        </form>
    </div>
</template>
