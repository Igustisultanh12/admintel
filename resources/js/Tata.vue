<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Lambang from './Lambang.vue';
import { tanya } from './dialog';
import { pakaiDiam } from './pakaiDiam';

const page = usePage();
const masuk = computed(() => page.props.masuk);
const kontak = computed(() => page.props.kontak);
const lebar = computed(() => (['Masuk', 'Persyaratan', 'Chat'].includes(page.component) ? 'max-w-5xl' : 'max-w-2xl'));

const keluar = async () => {
    if (await tanya('Keluar dari ADMINTEL?', 'Anda perlu mengisi nomor dan tanggal lahir lagi untuk masuk.', 'Keluar')) router.post('/keluar');
};
// HP sering dipakai bergantian.
pakaiDiam(() => (masuk.value ? page.props.menitDiam : 0), () => router.post('/keluar', { otomatis: true }));
</script>

<template>
    <div class="flex min-h-dvh flex-col">
        <header class="border-b border-garis">
            <div class="mx-auto flex h-16 items-center justify-between px-5" :class="lebar">
                <Link :href="masuk && !page.props.dariQr ? '/beranda' : '/'" class="flex items-center gap-2.5 text-lg font-extrabold tracking-tight">
                    <Lambang class="size-7" />
                    ADMINTEL
                </Link>
                <button v-if="masuk" type="button" class="-mr-3 rounded-lg px-3 py-2 text-sm font-semibold text-redup transition-colors hover:bg-kabut hover:text-tinta" @click="keluar">Keluar</button>
            </div>
        </header>

        <p v-if="page.props.pengumuman && page.component !== 'Galat'" class="bg-kabut" role="status">
            <span class="mx-auto block px-5 py-3 text-sm whitespace-pre-line" :class="lebar">{{ page.props.pengumuman }}</span>
        </p>

        <!-- Kunci berganti hanya saat pindah halaman, jadi muat ulang data tidak mengulang animasi. -->
        <main :key="page.component" class="halaman mx-auto w-full flex-1 px-5 py-8 sm:py-12" :class="lebar">
            <slot />
        </main>

        <footer class="border-t border-garis">
            <p class="mx-auto px-5 py-5 text-sm text-redup" :class="lebar">
                Butuh bantuan?
                <!-- Saat gangguan atau pemeliharaan, live chat ikut tidak bisa dibuka. -->
                <Link v-if="page.component !== 'Galat' && page.component !== 'Chat'" href="/chat" class="tautan">Hubungi {{ kontak.nama }} lewat live chat</Link>
                <a v-else-if="kontak.wa" :href="`https://wa.me/${kontak.wa}`" target="_blank" rel="noopener noreferrer" class="tautan">Hubungi {{ kontak.nama }} lewat WhatsApp</a>
                <template v-else>Hubungi {{ kontak.nama }} di kantor.</template>
            </p>
        </footer>
    </div>
</template>
