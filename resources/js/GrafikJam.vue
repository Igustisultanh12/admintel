<script setup>
// Batang per jam selama 24 jam. Arahkan, ketuk, atau pindah dengan tombol panah untuk melihat angkanya.
import { computed, ref } from 'vue';

const props = defineProps({
    data: { type: Array, required: true }, // [{ jam, <kunci>: angka|null }]
    seri: { type: Array, required: true }, // [{ kunci, nama, warna }], ditumpuk dari bawah
    judul: { type: String, required: true },
    satuan: { type: String, default: '' },
});
const total = (d) => props.seri.reduce((n, s) => n + (d[s.kunci] || 0), 0);
/** Batas atas yang bulat supaya label sumbu mudah dibaca. */
const atas = computed(() => {
    const m = Math.max(4, ...props.data.map(total));
    const satuan = 10 ** Math.floor(Math.log10(m));
    return [1, 2, 4, 5, 10].map((k) => k * satuan).find((v) => v >= m);
});
const kosong = computed(() => props.data.every((d) => !total(d)));
const aktif = ref(null);
const geser = (n) => { aktif.value = Math.min(props.data.length - 1, Math.max(0, (aktif.value ?? (n > 0 ? -1 : props.data.length)) + n)); };
const angka = (n) => (n == null ? '-' : n.toLocaleString('id-ID') + (props.satuan ? ` ${props.satuan}` : ''));
</script>

<template>
    <figure>
        <figcaption class="flex flex-wrap items-center justify-between gap-x-5 gap-y-1">
            <span class="font-bold">{{ judul }}</span>
            <span v-if="seri.length > 1" class="flex gap-4 text-sm text-redup">
                <span v-for="s in seri" :key="s.kunci" class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm" :style="{ background: s.warna }" />{{ s.nama }}</span>
            </span>
        </figcaption>
        <div class="relative mt-4 h-44 pl-10" @pointerleave="aktif = null">
            <div v-for="g in [1, 0.5, 0]" :key="g" class="absolute inset-x-0 border-t" :class="g ? 'border-garis/70' : 'border-[#9fb0bc]'" :style="{ bottom: `${g * 100}%` }">
                <span class="absolute -top-2.5 left-0 bg-white pr-1.5 text-xs text-redup tabular-nums">{{ (atas * g).toLocaleString('id-ID') }}</span>
            </div>
            <p v-if="kosong" class="absolute inset-0 flex items-center justify-center pl-10 text-sm text-redup">Belum ada panggilan dalam 24 jam terakhir</p>
            <div class="relative flex h-full items-end" tabindex="0" role="group" :aria-label="`${judul}. Pakai tombol panah kiri dan kanan.`"
                @keydown.right.prevent="geser(1)" @keydown.left.prevent="geser(-1)" @blur="aktif = null">
                <div v-for="(d, i) in data" :key="d.jam + i" class="relative flex h-full flex-1 items-end justify-center" @pointerenter="aktif = i" @pointerdown="aktif = i">
                    <span v-if="aktif === i" class="absolute inset-0 bg-kabut" />
                    <span class="batang relative flex h-full w-3/5 max-w-5 flex-col-reverse gap-0.5" :style="{ '--jeda': `${i * 18}ms` }">
                        <template v-for="s in seri" :key="s.kunci"><span v-if="d[s.kunci]" class="block min-h-0.5 last:rounded-t" :style="{ height: `${(d[s.kunci] / atas) * 100}%`, background: s.warna }" /></template>
                    </span>
                </div>
                <div v-if="aktif !== null" class="pointer-events-none absolute top-0 z-1 rounded-lg border border-garis bg-white px-3 py-2 text-sm whitespace-nowrap shadow-md"
                    :style="aktif < 12 ? { left: `${((aktif + 1) / 24) * 100}%` } : { right: `${((24 - aktif) / 24) * 100}%` }" role="status">
                    <p class="text-redup">Pukul {{ data[aktif].jam }}</p>
                    <p v-for="s in seri" :key="s.kunci" class="flex items-center gap-2"><span class="size-2.5 rounded-sm" :style="{ background: s.warna }" /><strong class="tabular-nums">{{ angka(data[aktif][s.kunci]) }}</strong> {{ s.nama.toLowerCase() }}</p>
                </div>
            </div>
        </div>
        <div class="mt-1.5 flex pl-10 text-xs text-redup tabular-nums" aria-hidden="true">
            <span v-for="(d, i) in data" :key="i" class="flex-1 text-center whitespace-nowrap"><span v-if="i % 6 === 0" class="-mx-4">{{ d.jam }}</span></span>
        </div>
        <details class="mt-2 text-sm">
            <summary class="cursor-pointer text-redup hover:text-tinta">Lihat sebagai tabel</summary>
            <div class="mt-2 max-h-60 overflow-auto">
                <table class="tabel">
                    <thead><tr><th>Jam</th><th v-for="s in seri" :key="s.kunci">{{ s.nama }}</th></tr></thead>
                    <tbody><tr v-for="(d, i) in data" :key="i"><td>{{ d.jam }}</td><td v-for="s in seri" :key="s.kunci" class="tabular-nums">{{ angka(d[s.kunci]) }}</td></tr></tbody>
                </table>
            </div>
        </details>
    </figure>
</template>
