// Satu pintu untuk semua SweetAlert supaya tampilannya seragam. Isi selalu teks biasa, tidak pernah HTML.
import Swal from 'sweetalert2/dist/sweetalert2.js';

const dasar = Swal.mixin({
    customClass: { popup: 'admintel', confirmButton: 'tombol', cancelButton: 'tombol-tepi' },
    buttonsStyling: false,
    reverseButtons: true,
    confirmButtonText: 'Mengerti',
    cancelButtonText: 'Batal',
});

export const tampilkan = (d) => (d ? dasar.fire({ icon: d.ikon, title: d.judul, text: d.teks }) : undefined);

/** Pemberitahuan kecil di atas halaman saat data berubah sendiri. */
export const kabari = (judul) => Swal.fire({ toast: true, position: 'top', icon: 'info', title: judul, timer: 5000, timerProgressBar: true, showConfirmButton: false, customClass: { popup: 'admintel-kabar' } });

export const tutupDialog = () => Swal.close();

export const belumTerinput = () => tampilkan({
    ikon: 'warning',
    judul: 'Mohon maaf data anda belum terinput',
    teks: 'Hubungi petugas agar data Anda diinput terlebih dahulu.',
});

export const tanya = async (judul, teks, ya) =>
    (await dasar.fire({ icon: 'question', title: judul, text: teks, showCancelButton: true, confirmButtonText: ya })).isConfirmed;
