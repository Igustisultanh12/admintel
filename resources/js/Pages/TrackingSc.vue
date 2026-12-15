<script setup>
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import KembaliBeranda from '../KembaliBeranda.vue';
import { kabari } from '../dialog';
import { pakaiPantau } from '../pantau';

const props = defineProps({ tahapan: { type: Array, required: true }, pengajuan: { type: Array, required: true } });

const dipilih = ref(props.pengajuan[0].id);
const p = computed(() => props.pengajuan.find((x) => x.id === dipilih.value) || props.pengajuan[0]);

pakaiPantau(15);
watch(() => [p.value.id, p.value.tahap], ([id, tahap], [idLama, tahapLama]) => {
    if (id === idLama && tahap !== tahapLama) kabari(`Berkas Anda sekarang di tahap ${tahap}: ${props.tahapan[tahap - 1]?.judul}`);
});

const STATUS = {
    proses: { teks: 'Sedang diproses', warna: 'text-laut' },
    selesai: { teks: 'Selesai', warna: 'text-selesai' },
    perbaikan: { teks: 'Perlu perbaikan berkas', warna: 'text-perlu' },
    ditolak: { teks: 'Ditolak', warna: 'text-salah' },
};
const NAMA_BAGIAN = { Denintel: 'Di Denintel', Sintel: 'Di Staf Intelijen (Sintel)', Selesai: 'Selesai' };

const tanggal = (iso) => new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

// Tahap dikelompokkan menurut meja yang memegang berkas, supaya pemohon tahu berkasnya ada di mana.
const jalur = computed(() => {
    const hasil = [];
    for (const t of props.tahapan) {
        const catatan = p.value.riwayat.filter((r) => r.tahap === t.id).at(-1);
        const keadaan = t.id < p.value.tahap || (t.id === 10 && p.value.tahap === 10) ? 'lewat' : t.id === p.value.tahap ? 'kini' : 'nanti';
        if (hasil.at(-1)?.bagian !== t.bagian) hasil.push({ bagian: t.bagian, isi: [] });
        hasil.at(-1).isi.push({ ...t, keadaan, waktu: keadaan === 'nanti' ? null : catatan?.waktu });
    }
    return hasil;
});

// Ketuk tahap untuk membaca penjelasannya.
const terbuka = ref(null);
watch(dipilih, () => { terbuka.value = null; });

const KELILING = 2 * Math.PI * 26;
const jeda = (id) => ({ '--jeda': `${(id - 1) * 90}ms` });
</script>

<template>
    <Head title="Tracking SC" />
    <KembaliBeranda />
    <h1>Tracking SC</h1>

    <div v-if="pengajuan.length > 1" class="mt-5">
        <label for="pilih" class="label">Pilih pengajuan</label>
        <select id="pilih" v-model="dipilih" class="isian">
            <option v-for="x in pengajuan" :key="x.id" :value="x.id">{{ x.keperluan || 'Kedinasan' }}, {{ tanggal(x.dibuat) }}</option>
        </select>
    </div>

    <section class="mt-6 rounded-xl bg-kabut p-5" aria-live="polite">
        <div class="flex items-start gap-4">
            <div class="relative size-16 shrink-0">
                <svg :key="p.id" viewBox="0 0 60 60" class="size-full -rotate-90" aria-hidden="true">
                    <circle cx="30" cy="30" r="26" fill="none" stroke="var(--color-garis)" stroke-width="6" />
                    <circle cx="30" cy="30" r="26" fill="none" :stroke="p.tahap === 10 ? 'var(--color-selesai)' : 'var(--color-laut)'" stroke-width="6" stroke-linecap="round"
                        class="cincin" :style="{ '--penuh': KELILING, '--sisa': KELILING * (1 - p.tahap / 10) }" />
                </svg>
                <p class="absolute inset-0 flex items-center justify-center text-sm font-bold"><span class="sr-only">Tahap </span>{{ p.tahap }}/10</p>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-semibold" :class="(STATUS[p.status] || STATUS.proses).warna">{{ (STATUS[p.status] || STATUS.proses).teks }}</p>
                <p class="mt-0.5 text-lg leading-snug font-bold text-balance">{{ tahapan[p.tahap - 1]?.judul }}</p>
                <p class="mt-1.5 text-sm text-redup text-pretty">{{ tahapan[p.tahap - 1]?.keterangan }}</p>
            </div>
        </div>
        <p v-if="p.catatan" class="mt-4 border-t border-garis pt-4 text-sm whitespace-pre-line"><span class="font-semibold">Catatan petugas:</span> {{ p.catatan }}</p>
        <p v-if="p.sudah_diambil" class="mt-3 text-sm font-semibold text-selesai">SC sudah diambil.</p>
        <div v-if="p.pratinjau_jam" class="mt-4 border-t border-garis pt-4">
            <a :href="`/tracking-sc/${p.id}/pratinjau`" target="_blank" rel="noopener" class="tautan">Lihat pratinjau SC</a>
            <p class="mt-1 text-sm text-redup">Tersedia sekitar {{ p.pratinjau_jam }} jam lagi.</p>
        </div>
    </section>

    <section :key="p.id" class="mt-9">
        <h2 class="sr-only">Semua tahap</h2>
        <div v-for="b in jalur" :key="b.bagian" class="mb-6">
            <h3 class="mb-2 font-bold">{{ NAMA_BAGIAN[b.bagian] || b.bagian }}</h3>
            <ol>
                <li v-for="(t, i) in b.isi" :key="t.id" class="relative" :style="jeda(t.id)" :aria-current="t.keadaan === 'kini' ? 'step' : undefined">
                    <span v-if="i < b.isi.length - 1" class="absolute top-9 -bottom-2 left-[0.8125rem] w-0.5 bg-garis" aria-hidden="true">
                        <span v-if="t.keadaan === 'lewat'" class="garis-tumbuh block size-full bg-laut" />
                    </span>
                    <button type="button" class="group flex w-full gap-4 rounded-lg py-2 text-left" :aria-expanded="terbuka === t.id" @click="terbuka = terbuka === t.id ? null : t.id">
                        <span class="relative mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                            :class="{ lewat: 'bulat-muncul bg-laut text-white', kini: 'denyut bg-white text-laut ring-2 ring-laut', nanti: 'bg-kabut text-redup' }[t.keadaan]">
                            <svg v-if="t.keadaan === 'lewat'" viewBox="0 0 20 20" class="size-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 10.5 3.5 3.5L15 7" /></svg>
                            <template v-else>{{ t.id }}</template>
                        </span>
                        <span class="min-w-0 flex-1 pt-1">
                            <span class="flex items-start justify-between gap-3">
                                <span class="text-[0.9375rem] group-hover:text-laut" :class="t.keadaan === 'kini' ? 'font-bold' : t.keadaan === 'lewat' ? 'font-medium' : 'text-redup'">{{ t.judul }}</span>
                                <svg viewBox="0 0 20 20" class="mt-0.5 size-4 shrink-0 text-redup transition-transform duration-200" :class="{ 'rotate-180': terbuka === t.id }" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 8 5 5 5-5" /></svg>
                            </span>
                            <span v-if="t.waktu" class="block text-sm text-redup">{{ tanggal(t.waktu) }}</span>
                            <span class="buka-tutup" :class="{ terbuka: terbuka === t.id }"><span class="block overflow-hidden"><span class="block pt-1.5 pb-1 text-sm text-redup text-pretty">{{ t.keterangan }}</span></span></span>
                        </span>
                    </button>
                </li>
            </ol>
        </div>
    </section>

    <dl class="grid grid-cols-[8.5rem_1fr] gap-y-2.5 border-t border-garis pt-6 text-sm">
        <dt class="text-redup">Nama</dt><dd>{{ p.nama }}</dd>
        <template v-if="p.kode"><dt class="text-redup">Kode pengajuan</dt><dd>{{ p.kode }}</dd></template>
        <dt class="text-redup">Keperluan</dt><dd>{{ p.keperluan || 'Kedinasan' }}</dd>
        <dt class="text-redup">Kesatuan</dt><dd>{{ p.kesatuan || '-' }}</dd>
        <template v-if="p.nomor_skhpp"><dt class="text-redup">Nomor SKHPP</dt><dd>{{ p.nomor_skhpp }}</dd></template>
        <template v-if="p.nomor_sc"><dt class="text-redup">Nomor SC</dt><dd>{{ p.nomor_sc }}</dd></template>
    </dl>
</template>
