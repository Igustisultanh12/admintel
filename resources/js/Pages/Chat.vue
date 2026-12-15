<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { tampilkan, tanya } from '../dialog';
import { pakaiPantau } from '../pantau';

const props = defineProps({ chat: Object, tamu: Boolean });
const page = usePage();
const pesan = computed(() => props.chat?.pesan ?? []);
const form = useForm({ nama: '', no_wa: '', isi: '' });
const kotak = ref(null);

pakaiPantau(5);
const keBawah = () => nextTick(() => { if (kotak.value) kotak.value.scrollTop = kotak.value.scrollHeight; });
onMounted(keBawah);
watch(() => pesan.value.at(-1)?.id, keBawah);

const kirim = () => {
    if (form.processing) return;
    form.transform((d) => (props.chat || !props.tamu ? { isi: d.isi } : d)).post('/chat', {
        preserveScroll: true,
        onSuccess: () => form.reset('isi'),
        onError: (salah) => tampilkan({ ikon: 'info', judul: 'Pesan belum terkirim', teks: Object.values(salah)[0] }),
    });
};
const enter = (e) => { if (!e.shiftKey && !e.isComposing) { e.preventDefault(); if (form.isi.trim()) kirim(); } };
const tinggalkan = async () => {
    if (await tanya('Tutup chat di HP ini?', 'Percakapan tidak bisa dibuka lagi dari HP ini.', 'Tutup chat')) router.post('/chat/tinggalkan');
};
const waktu = (iso) => new Date(iso).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <Head title="Live chat" />
    <div class="grid gap-8 lg:grid-cols-[20rem_1fr] lg:gap-12">
        <div>
            <Link :href="tamu ? '/' : '/beranda'" class="mb-5 -ml-1 inline-flex items-center gap-1 rounded px-1 py-1 text-sm font-semibold text-redup hover:text-tinta">
                <svg viewBox="0 0 20 20" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 4-6 6 6 6" /></svg>
                Kembali
            </Link>
            <h1>Live chat petugas</h1>
            <p class="mt-3 text-redup text-pretty">{{ page.props.kontak.nama }} membalas di halaman ini pada jam kerja. Balasan muncul sendiri, tanpa memuat ulang halaman.</p>
            <template v-if="tamu">
                <p class="mt-3 text-sm text-redup text-pretty">Anda belum masuk, jadi petugas tidak bisa memberikan data SKHPP atau SC di sini. Untuk itu, <Link href="/" class="tautan">masuk dulu</Link>.</p>
                <p v-if="chat" class="mt-3 text-sm text-redup text-pretty">Percakapan ini bisa dibuka lagi dari HP atau komputer ini selama 7 hari. <button type="button" class="tautan" @click="tinggalkan">Tutup chat di sini</button></p>
            </template>
        </div>

        <section class="flex flex-col overflow-hidden rounded-2xl border border-garis" aria-label="Percakapan">
            <div v-if="chat" ref="kotak" class="h-[26rem] max-h-[55dvh] space-y-3 overflow-y-auto bg-kabut p-4 sm:p-5" aria-live="polite">
                <div v-for="p in pesan" :key="p.id" class="flex" :class="p.dari === 'pemohon' ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[85%] rounded-2xl px-4 py-2.5" :class="p.dari === 'pemohon' ? 'bg-laut text-white' : 'border border-garis bg-white'">
                        <p v-if="p.dari === 'petugas'" class="text-xs font-bold text-laut">Petugas</p>
                        <p class="break-words whitespace-pre-wrap">{{ p.isi }}</p>
                        <p class="mt-1 text-xs" :class="p.dari === 'pemohon' ? 'text-white/80' : 'text-redup'">{{ waktu(p.waktu) }}</p>
                    </div>
                </div>
                <p v-if="chat.status === 'selesai'" class="pt-2 text-center text-sm text-redup">Petugas menandai percakapan ini selesai. Tulis lagi bila masih perlu bantuan.</p>
                <p v-else-if="pesan.at(-1)?.dari === 'pemohon'" class="pt-2 text-center text-sm text-redup">Pesan terkirim. Menunggu balasan petugas.</p>
            </div>

            <form class="space-y-4 p-4 sm:p-5" :class="{ 'border-t border-garis': chat }" novalidate @submit.prevent="kirim">
                <div v-if="!chat && tamu" class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nama" class="label">Nama</label>
                        <input id="nama" v-model="form.nama" type="text" maxlength="100" autocomplete="name" class="isian" :aria-invalid="!!form.errors.nama" />
                        <p v-if="form.errors.nama" class="pesan-salah">{{ form.errors.nama }}</p>
                    </div>
                    <div>
                        <label for="no_wa" class="label">WhatsApp (boleh kosong)</label>
                        <input id="no_wa" v-model="form.no_wa" type="tel" maxlength="25" autocomplete="tel" placeholder="081234567890" class="isian" :aria-invalid="!!form.errors.no_wa" />
                        <p v-if="form.errors.no_wa" class="pesan-salah">{{ form.errors.no_wa }}</p>
                    </div>
                </div>
                <div>
                    <label for="isi" :class="chat ? 'sr-only' : 'label'">Pesan</label>
                    <textarea id="isi" v-model="form.isi" :rows="chat ? 2 : 4" maxlength="1000" placeholder="Tulis pesan Anda" class="isian resize-none" :aria-invalid="!!form.errors.isi" @keydown.enter="enter" />
                </div>
                <button type="submit" class="tombol w-full sm:w-auto" :disabled="form.processing || !form.isi.trim()">{{ form.processing ? 'Mengirim…' : 'Kirim pesan' }}</button>
            </form>
        </section>
    </div>
</template>
