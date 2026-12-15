// Kode di log menjadi kalimat yang dimengerti admin. Kode yang belum terdaftar tetap tampil apa adanya.
export const AKSI = {
    masuk: 'Masuk', qr: 'Buka QR/link', keluar: 'Keluar', lihat_sc: 'Buka Tracking SC', pratinjau_sc: 'Buka pratinjau SC', kirim_foto: 'Kirim foto', kirim_chat: 'Kirim chat', foto_mencurigakan: 'Foto ditolak',
    lihat_skhpp: 'Buka data SKHPP', tinjau_skhpp: 'Review data SKHPP', verifikasi: 'Kode Google Authenticator', ganti_sandi: 'Ganti kata sandi',
    ubah_api: 'Ubah koneksi API', ubah_pengaturan: 'Ubah pengaturan', ubah_persyaratan: 'Ubah persyaratan', ubah_merek: 'Ubah logo', konfirmasi_sandi: 'Konfirmasi kata sandi', cari_nomor: 'Cari nomor pemohon',
    kirim_antrean: 'Kirim ulang foto', hapus_antrean: 'Hapus antrean foto',
};
export const HASIL = {
    ok: 'Berhasil', benar: 'Data benar', koreksi: 'Ada koreksi', terkirim: 'Terkirim', menunggu: 'Menunggu', gagal: 'Gagal', ditolak: 'Ditolak', gagal_uji: 'Gagal tersambung',
    belum_terinput: 'Data belum terinput', terkunci: 'Terkunci, terlalu banyak salah', gangguan: 'SINDEN gangguan', akses_berakhir: 'Sesi berakhir',
    link_tidak_berlaku: 'Link tidak berlaku', chat_berakhir: 'Percakapan berakhir', sudah_terkirim: 'Foto sudah terkirim', izin_tidak_berlaku: 'Izin unggah berakhir', data_berubah: 'Data baru diubah',
    kode_php: 'Berisi kode PHP', skrip_web: 'Berisi skrip web', program: 'Berisi program', arsip: 'Berisi berkas arsip', dokumen: 'Berisi dokumen PDF', nama_berkas: 'Nama berkas berbahaya',
    tidak_terjangkau: 'SINDEN tidak menjawab', invalid_key: 'Kunci API ditolak', key_expired: 'Kunci API kedaluwarsa', client_inactive: 'Aplikasi dinonaktifkan di SINDEN',
    ip_not_allowed: 'IP server belum diizinkan', forbidden: 'Kunci API tidak punya hak', rate_limited: 'Terlalu banyak permintaan', tanpa_kode: 'Jawaban tidak dikenal',
};
const BAIK = ['ok', 'benar', 'koreksi', 'terkirim', 'sudah_terkirim'];
export const warnaHasil = (h) => (BAIK.includes(h) ? 'text-selesai' : h === 'menunggu' ? 'text-perlu' : 'text-salah');
export const jam = (iso) => new Date(iso).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit' });
