<?php

use App\Models\Admin;
use App\Models\AntreanFoto;
use App\Services\Sinden;
use App\Support\Setelan;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

Artisan::command('admintel:kirim-foto', function (Sinden $sinden) {
    Cache::forever('denyut-jadwal', now()->timestamp); // tanda cron berjalan, dibaca halaman Monitoring
    AntreanFoto::where('status', 'menunggu')->where('coba_lagi_at', '<=', now())->orderBy('created_at')->limit(20)->get()
        ->each(fn (AntreanFoto $a) => $this->line("{$a->id}: " . $a->kirim($sinden)));
})->purpose('Kirim ulang foto pemohon yang tertunda ke SINDEN');

Artisan::command('admintel:bersihkan', function (Sinden $sinden) {
    DB::table('log_akses')->where('waktu', '<', now()->subDays((int) Setelan::ambil('jejak_hari')))->delete();
    DB::table('log_api')->where('waktu', '<', now()->subDays(30))->delete();
    DB::table('log_admin')->where('waktu', '<', now()->subYear())->delete();
    DB::table('sessions')->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())->delete();
    AntreanFoto::where('status', 'menunggu')->where('kedaluwarsa_at', '<', now())->get()->each->kirim($sinden); // menjadi "gagal", berkas terhapus
    AntreanFoto::where('updated_at', '<', now()->subDays(7))->get()->each->buang();

    // Berkas tanpa baris antrean (mis. server mati di tengah penyimpanan).
    $disk = Storage::disk('local');
    foreach ($disk->files('antrean') as $f) {
        if ($disk->lastModified($f) < now()->subHours(AntreanFoto::MASA_JAM + 1)->timestamp) {
            $disk->delete($f);
        }
    }
})->purpose('Hapus log lama, sesi habis, dan sisa antrean foto');

Artisan::command('admintel:admin {username} {--nama=} {--hapus : Hapus akun ini}', function () {
    $u = mb_strtolower(trim($this->argument('username')));
    if (!preg_match('/^[a-z0-9._-]{3,50}$/', $u)) {
        $this->error('Nama pengguna 3 sampai 50 huruf kecil atau angka, tanpa spasi.');
        return 1;
    }
    $admin = Admin::firstOrNew(['username' => $u]);
    $ada = $admin->exists;
    if ($this->option('hapus')) {
        $admin->delete();
        $this->info($ada ? "Akun {$u} dihapus." : "Akun {$u} tidak ada.");
        return 0;
    }
    if ($ada && !$this->confirm("Akun {$u} sudah ada. Reset kata sandi dan Google Authenticator-nya?")) {
        return 1;
    }
    $admin->nama = $this->option('nama') ?: ($admin->nama ?: $u);
    $sandi = $admin->reset();
    $this->info(($ada ? 'Akun direset' : 'Akun admin dibuat') . ". Nama pengguna: {$u}");
    $this->line("Kata sandi sementara: {$sandi}");
    $this->line('Hanya tampil sekali, dan wajib diganti saat pertama masuk.');
    return 0;
})->purpose('Buat akun admin, atau reset sandi dan Google Authenticator-nya');
