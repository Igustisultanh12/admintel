<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ daftar: { type: Array, required: true } });

// Layar lebar: daftar di kiri, berkas di kanan, selalu ada yang terpilih. HP: buka-tutup di tempat.
const lebar = () => window.matchMedia('(min-width: 64rem)').matches;
const dipilih = ref(lebar() ? 0 : null);
const pilih = (i) => { dipilih.value = dipilih.value === i && !lebar() ? null : i; };
</script>

<template>
    <Head title="Persyaratan" />
    <Link href="/" class="mb-5 -ml-1 inline-flex items-center gap-1 rounded px-1 py-1 text-sm font-semibold text-redup hover:text-tinta">
        <svg viewBox="0 0 20 20" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 4-6 6 6 6" /></svg>
        Kembali
    </Link>
    <h1>Persyaratan permohonan</h1>
    <p class="mt-3 text-redup text-pretty">Pilih jenis permohonan untuk melihat berkas yang harus disiapkan.</p>

    <!-- Baris terakhir (1fr) menampung sisa tinggi panel kanan, supaya tombol di kiri tidak ikut meregang. -->
    <ul v-if="daftar.length" class="mt-8 border-t border-garis lg:grid lg:grid-cols-[20rem_1fr] lg:gap-x-12 lg:border-0" :style="{ gridTemplateRows: `repeat(${daftar.length}, auto) 1fr` }">
        <li v-for="(p, i) in daftar" :key="i" class="border-b border-garis lg:contents">
            <button type="button" class="group flex w-full items-center justify-between gap-4 py-5 text-left lg:col-start-1 lg:rounded-lg lg:px-4 lg:py-4"
                :class="dipilih === i ? 'lg:bg-kabut' : 'lg:hover:bg-kabut'" :aria-expanded="dipilih === i" :aria-controls="`berkas-${i}`" @click="pilih(i)">
                <span class="min-w-0">
                    <span class="block text-lg font-bold break-words group-hover:text-laut" :class="{ 'text-laut': dipilih === i }">{{ p.nama }}</span>
                    <span class="mt-0.5 block text-sm text-redup">{{ p.berkas.length }} berkas</span>
                </span>
                <svg viewBox="0 0 20 20" class="size-5 shrink-0 text-redup transition-transform duration-200 lg:-rotate-90" :class="{ 'rotate-180': dipilih === i }" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 7 6 6 6-6" /></svg>
            </button>
            <section v-show="dipilih === i" :id="`berkas-${i}`" :aria-label="`Berkas ${p.nama}`" class="pb-6 lg:col-start-2 lg:rounded-2xl lg:border lg:border-garis lg:p-8" :style="{ gridRow: `1 / span ${daftar.length + 1}` }">
                <h2 class="mb-5 hidden text-xl font-bold lg:block">{{ p.nama }}</h2>
                <ol class="space-y-3">
                    <li v-for="(b, n) in p.berkas" :key="n" class="flex gap-3">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-kabut text-xs font-bold text-laut" aria-hidden="true">{{ n + 1 }}</span>
                        <span class="min-w-0 break-words">{{ b }}</span>
                    </li>
                </ol>
            </section>
        </li>
    </ul>
    <p v-else class="mt-8 border-t border-garis pt-5 text-redup">Daftar persyaratan belum tersedia. Silakan hubungi petugas.</p>
</template>
