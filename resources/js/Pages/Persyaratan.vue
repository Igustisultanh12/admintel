<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({ daftar: { type: Array, required: true } });
</script>

<template>
    <Head title="Persyaratan" />
    <Link href="/" class="mb-5 -ml-1 inline-flex items-center gap-1 rounded px-1 py-1 text-sm font-semibold text-redup hover:text-tinta">
        <svg viewBox="0 0 20 20" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 4-6 6 6 6" /></svg>
        Kembali
    </Link>
    <h1>Persyaratan permohonan</h1>
    <p class="mt-3 text-redup text-pretty">Pilih jenis permohonan untuk melihat berkas yang harus disiapkan.</p>

    <ul v-if="daftar.length" class="berurutan mt-8 divide-y divide-garis border-y border-garis">
        <li v-for="(p, i) in daftar" :key="i" :style="{ '--i': i }">
            <details class="group">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 [&::-webkit-details-marker]:hidden">
                    <span class="min-w-0">
                        <span class="block text-lg font-bold break-words group-hover:text-laut">{{ p.nama }}</span>
                        <span class="mt-0.5 block text-sm text-redup">{{ p.berkas.length }} berkas</span>
                    </span>
                    <svg viewBox="0 0 20 20" class="size-5 shrink-0 text-redup transition-transform duration-200 group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 7 6 6 6-6" /></svg>
                </summary>
                <ol class="space-y-3 pb-6">
                    <li v-for="(b, n) in p.berkas" :key="n" class="flex gap-3">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-kabut text-xs font-bold text-laut" aria-hidden="true">{{ n + 1 }}</span>
                        <span class="min-w-0 break-words">{{ b }}</span>
                    </li>
                </ol>
            </details>
        </li>
    </ul>
    <p v-else class="mt-8 border-t border-garis pt-5 text-redup">Daftar persyaratan belum tersedia. Silakan hubungi petugas.</p>
</template>
