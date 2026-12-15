<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Lambang from './Lambang.vue';
import { pakaiDiam } from './pakaiDiam';

const page = usePage();
const menu = [
    ['/admin', 'Monitoring', 'Admin/Monitoring'],
    ['/admin/log', 'Log', 'Admin/Log'],
    ['/admin/antrean', 'Antrean foto', 'Admin/Antrean'],
    ['/admin/pengaturan', 'Pengaturan', 'Admin/Pengaturan'],
];
const terkunci = computed(() => page.props.admin?.harus_ganti_sandi);
const keluar = () => router.post('/admin/keluar');
pakaiDiam(() => page.props.menitDiam, keluar);
</script>

<template>
    <div class="min-h-dvh">
        <header class="sticky top-0 z-10 border-b border-garis bg-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-3 px-5 md:gap-x-8">
                <Link href="/admin" class="flex h-16 items-center gap-2.5 text-lg font-extrabold tracking-tight"><Lambang class="size-7" />ADMINTEL <span class="hidden text-sm font-semibold text-redup sm:inline">Admin</span></Link>
                <div class="ml-auto flex items-center gap-1 text-sm font-semibold text-redup md:order-3">
                    <Link href="/admin/sandi" class="max-w-32 truncate rounded-lg px-3 py-2 hover:bg-kabut hover:text-tinta" :title="`Ganti kata sandi ${page.props.admin?.nama}`">{{ page.props.admin?.nama }}</Link>
                    <button type="button" class="-mr-3 rounded-lg px-3 py-2 hover:bg-kabut hover:text-tinta" @click="keluar">Keluar</button>
                </div>
                <nav v-if="!terkunci" aria-label="Menu admin" class="-mx-5 flex w-[calc(100%+2.5rem)] gap-1 overflow-x-auto px-3 md:mx-0 md:w-auto md:px-0">
                    <Link v-for="[alamat, nama, komponen] in menu" :key="alamat" :href="alamat" class="relative px-3 py-3 text-sm font-semibold whitespace-nowrap md:py-5"
                        :class="page.component === komponen ? 'text-laut' : 'text-redup hover:text-tinta'" :aria-current="page.component === komponen ? 'page' : undefined">
                        {{ nama }}
                        <span v-if="page.component === komponen" class="garis-menu absolute inset-x-3 bottom-0 h-0.5 bg-laut" />
                    </Link>
                </nav>
            </div>
        </header>
        <main :key="page.component" class="halaman mx-auto max-w-6xl px-5 py-8"><slot /></main>
    </div>
</template>
