<script setup>
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import KembaliBeranda from '../KembaliBeranda.vue';
import PeriksaSkhpp from '../PeriksaSkhpp.vue';
import { kabari } from '../dialog';
import { pakaiPantau } from '../pantau';

const props = defineProps({ daftar: { type: Array, required: true } });
const dipilih = ref(props.daftar[0].id);
const s = computed(() => props.daftar.find((x) => x.id === dipilih.value) || props.daftar[0]);
pakaiPantau(15);
watch(() => [s.value.id, s.value.versi, s.value.status], ([id, versi, status], [idLama, versiLama, statusLama]) => {
    if (id !== idLama) return;
    if (status !== statusLama && status === 'approved') kabari('SKHPP Anda sudah terbit');
    else if (versi !== versiLama) kabari('Data diperbarui petugas. Silakan periksa lagi.');
});
const tanggal = (iso) => new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
</script>

<template>
    <Head title="Review data SKHPP" />
    <KembaliBeranda />
    <h1>Review data SKHPP</h1>
    <div v-if="daftar.length > 1" class="mt-5">
        <label for="pilih" class="label">Pilih SKHPP</label>
        <select id="pilih" v-model="dipilih" class="isian">
            <option v-for="x in daftar" :key="x.id" :value="x.id">{{ x.nomor_skhpp || 'Belum terbit' }}, diajukan {{ tanggal(x.diajukan) }}</option>
        </select>
    </div>
    <div class="mt-5"><PeriksaSkhpp :key="s.id + s.versi" :skhpp="s" /></div>
</template>
