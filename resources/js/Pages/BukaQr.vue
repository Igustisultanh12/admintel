<script setup>
import { onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';

onMounted(() => {
    const token = decodeURIComponent(window.location.hash.slice(1));
    // Token tidak ditinggalkan di bilah alamat maupun riwayat browser.
    window.history.replaceState(window.history.state, '', '/foto');
    if (token) router.post('/qr', { token }, { replace: true });
    else router.visit('/', { replace: true });
});
</script>

<template>
    <Head title="Membuka link" />
    <p class="text-redup" role="status">Membuka halaman unggah foto…</p>
</template>
