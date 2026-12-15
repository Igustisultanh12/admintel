# ADMINTEL

Aplikasi untuk pemohon SKHPP dan SC: **Tracking SC**, **Upload foto SKHPP**, dan **Review data SKHPP**.
Admin punya panel sendiri di `/admin`: monitoring API, log, antrean foto, dan pengaturan.

Data tetap di SINDEN; ADMINTEL mengambil data satu pemohon lewat API setelah nomor identitas dan tanggal lahirnya cocok.

- API SINDEN: `docs/API_V1.md` bagian 6 di repo SINDEN

## Menjalankan di komputer sendiri

```bash
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan test
php artisan serve --port=8200
```

Untuk lokal, ubah di `.env`: `APP_ENV=local`, `APP_URL=http://127.0.0.1:8200`, `DB_CONNECTION=sqlite` (hapus `DB_DATABASE`),
dan `SESSION_SECURE_COOKIE=false`.

## Rilis

Urutannya penting: SINDEN dulu, `ADMINTEL_URL` paling akhir.

### 1. SINDEN (branch `feature/admintel-api`)

Cadangkan database, lalu setelah kode terpasang:

```bash
composer install --no-dev -o && npm install && npm run build
sudo -u www php artisan migrate --force
sudo -u www php artisan pemohon:isi-identitas --simpan   # hash nomor identitas data lama
sudo -u www php artisan skhpp:pindah-foto --simpan
sudo -u www php artisan sc:pindah-berkas --simpan
```

Lengkapi tanggal lahir pengajuan SC yang ditandai "Tanggal lahir belum diisi" (menu Tracking SC, tombol Edit).

Buat klien API di **Pengaturan > Integrasi API**: centang **hanya** "ADMINTEL: layanan pemohon", isi batas IP dengan IP
server ADMINTEL, dan salin kuncinya. Hak lain seperti "SKHPP (baca)" membuka data semua orang, jadi jangan dicentang.

### 2. ADMINTEL

Sebaiknya di server terpisah. Bila satu server dengan SINDEN, pakai user sistem dan user MySQL yang berbeda.

1. Buat database dan user MySQL khusus `admintel`.
2. Isi `.env` dari `.env.example`: `APP_URL`, `DB_*`, `SINDEN_API_KEY`, `KONTAK_WA`. Jalankan `php artisan key:generate`.
3. Pasang:

   ```bash
   composer install --no-dev -o && npm ci && npm run build
   php artisan migrate --force && php artisan db:seed --force && php artisan optimize
   ```

   Lalu buat akun admin. Kata sandi sementaranya tampil sekali:

   ```bash
   php artisan admintel:admin namaadmin --nama="Nama Lengkap"
   ```

   Buka `/admin`, pindai QR dengan Google Authenticator, lalu ganti kata sandi. HP hilang atau lupa sandi: jalankan
   perintah yang sama untuk reset. Hapus akun: tambahkan `--hapus`.

   PHP 8.2 atau lebih baru dengan ekstensi `gd`, `exif`, `fileinfo`, dan `pdo_mysql`.

4. Arahkan root situs ke folder `public`. `.env` hanya boleh dibaca user PHP (`chmod 600`).
5. Cron tiap menit, dijalankan sebagai user PHP (mengirim ulang foto yang tertunda dan menghapus data lama):

   ```text
   * * * * * php /lokasi/admintel/artisan schedule:run
   ```

6. Batas unggah: nginx `client_max_body_size 25m`; PHP `upload_max_filesize=12M`, `post_max_size=25M`.
7. **Di belakang Cloudflare**, nginx harus memulihkan IP asli pemohon. Tanpa ini semua pemohon terlihat dari IP yang
   sama dan bisa ikut terkunci karena kesalahan orang lain:

   ```nginx
   # satu baris set_real_ip_from untuk setiap rentang di https://www.cloudflare.com/ips/
   set_real_ip_from 173.245.48.0/20;
   real_ip_header CF-Connecting-IP;
   ```

   Dengan cara ini `TRUSTED_PROXIES` dibiarkan kosong. Jangan diisi `*`.

### 3. Uji, lalu pindahkan pemohon

Uji masuk, tiga menu, dan satu foto. Setelah berhasil, isi `ADMINTEL_URL` di `.env` SINDEN dan jalankan
`php artisan config:cache`. Mulai saat itu QR baru menuju ADMINTEL, `/tracking-sc` dan `/foto-skhpp` dialihkan, dan halaman
publik lama ditutup. Untuk membatalkan, kosongkan lagi `ADMINTEL_URL`.

## Hal yang perlu diketahui

- Logo dan favicon diatur di `/admin/pengaturan` dan tersimpan di `storage/app/private/merek`. Ikutkan folder itu saat mencadangkan atau pindah server.

- `APP_KEY` yang hilang membuat sesi dan foto yang belum terkirim tidak bisa dibuka. Data di SINDEN tidak terpengaruh.
- Bila `APP_KEY` atau `IDENTITAS_HASH_KEY` **SINDEN** diganti, pemohon tidak akan ditemukan sampai
  `pemohon:isi-identitas --simpan` dijalankan lagi. Permintaan foto yang masih terbuka harus dibuat ulang.
- Batas salah per nomor (5 per 15 menit, 10 per 24 jam) ditegakkan SINDEN. Petugas membukanya lewat **SKHPP > Buka kunci
  pemohon**. ADMINTEL menambahkan batas 30 percobaan per 15 menit per IP.
- Koneksi API yang disimpan lewat `/admin/pengaturan` (terenkripsi) dipakai lebih dulu daripada `SINDEN_API_*` di `.env`.
  Pengaturan baru diuji dulu ke SINDEN, dan ditolak bila tidak tersambung.
- `ADMIN_IP` membatasi panel `/admin` ke IP kantor. Dari alamat lain halamannya dijawab 404. Dianjurkan diisi.
- Log pemohon hanya berisi HMAC nomor dan IP, dihapus setelah 90 hari (bisa diubah admin). Log API 30 hari, log admin 1 tahun.
