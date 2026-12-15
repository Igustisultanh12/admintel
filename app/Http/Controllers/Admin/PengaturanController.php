<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SindenGagal;
use App\Http\Controllers\Controller;
use App\Services\Sinden;
use App\Support\JejakAdmin;
use App\Support\Merek;
use App\Support\Setelan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Koneksi API SINDEN, kontak, pengumuman, dan pemeliharaan. */
class PengaturanController extends Controller
{
    public function tampil()
    {
        $kunci = (string) Setelan::ambil('sinden_kunci');

        return Inertia::render('Admin/Pengaturan', [
            'api' => ['url' => Setelan::ambil('sinden_url'), 'kunci' => $kunci === '' ? null : substr($kunci, 0, 12)],
            'merek' => ['logo' => Merek::url('logo'), 'favicon' => Merek::url('favicon')],
            'persyaratan' => Setelan::persyaratan(),
            'umum' => [
                'kontak_nama' => Setelan::ambil('kontak_nama'),
                'kontak_wa' => Setelan::ambil('kontak_wa'),
                'pengumuman' => Setelan::ambil('pengumuman'),
                'pemeliharaan' => Setelan::nyala('pemeliharaan'),
                'jejak_hari' => (int) Setelan::ambil('jejak_hari'),
            ],
        ]);
    }

    /** Diuji dulu, baru disimpan: pengaturan yang tidak tersambung tidak bisa menggantikan yang sedang dipakai. */
    public function simpanApi(Request $request, Sinden $sinden)
    {
        $d = $request->validate([
            'url' => ['required', 'string', 'max:200', app()->isProduction() ? 'url:https' : 'url:http,https'],
            'kunci' => ['nullable', 'string', 'regex:/^snd_[a-z0-9]{8}_[A-Za-z0-9]{40}$/'],
            'sandi' => 'required|string',
        ], [
            'url.*' => 'Isi alamat API yang lengkap, diawali https://',
            'kunci.regex' => 'Kunci API tidak lengkap. Salin ulang dari SINDEN (diawali snd_).',
            'sandi.required' => 'Isi kata sandi Anda.',
        ]);
        $this->cekSandi($request, $d['sandi']);

        $url = rtrim($d['url'], '/');
        $kunciBaru = $d['kunci'] ?? null;
        // Alamat baru tanpa kunci baru akan membocorkan kunci tersimpan ke alamat itu.
        if ($url !== Setelan::ambil('sinden_url') && !$kunciBaru) {
            throw ValidationException::withMessages(['kunci' => 'Alamat API berubah. Isi juga kunci API-nya.']);
        }
        try {
            $hak = $sinden->ping($url, $kunciBaru ?: (string) Setelan::ambil('sinden_kunci'))['client']['scopes'] ?? [];
        } catch (SindenGagal $e) {
            JejakAdmin::catat('ubah_api', 'gagal_uji');
            throw ValidationException::withMessages(['url' => 'Pengaturan tidak disimpan. ' . match ($e->data['sebab'] ?? '') {
                'invalid_key' => 'SINDEN menolak kunci API ini.',
                'key_expired' => 'Kunci API sudah kedaluwarsa.',
                'client_inactive' => 'Aplikasi ini dinonaktifkan di SINDEN.',
                'ip_not_allowed' => 'IP server ini belum diizinkan di SINDEN.',
                default => 'SINDEN tidak menjawab di alamat ini.',
            }]);
        }
        if (!in_array('pemohon.access', $hak, true)) {
            throw ValidationException::withMessages(['kunci' => 'Kunci ini tidak punya hak "ADMINTEL: layanan pemohon" di SINDEN.']);
        }
        Setelan::simpan(['sinden_url' => $url] + ($kunciBaru ? ['sinden_kunci' => $kunciBaru] : []));
        Cache::forget('status-api');
        JejakAdmin::catat('ubah_api', 'ok', null, parse_url($url, PHP_URL_HOST) . ($kunciBaru ? ', kunci diganti' : ''));

        return redirect('/admin/pengaturan')->with('dialog', ['ikon' => 'success', 'judul' => 'Tersambung dan tersimpan', 'teks' => 'ADMINTEL sekarang memakai koneksi API ini.']);
    }

    public function simpanUmum(Request $request)
    {
        $d = $request->validate([
            'kontak_nama' => 'required|string|max:60',
            'kontak_wa' => ['nullable', 'regex:/^62\d{8,13}$/'],
            'pengumuman' => 'nullable|string|max:300',
            'pemeliharaan' => 'required|boolean',
            'jejak_hari' => 'required|integer|min:7|max:365',
        ], [
            'kontak_nama.*' => 'Isi nama kontak, maksimal 60 huruf.',
            'kontak_wa.regex' => 'Tulis nomor WhatsApp diawali 62, tanpa spasi. Contoh: 6281234567890.',
            'pengumuman.max' => 'Pengumuman maksimal 300 huruf.',
            'jejak_hari.*' => 'Isi antara 7 dan 365 hari.',
        ]);
        $tutup = (bool) $d['pemeliharaan'];
        $berubah = Setelan::nyala('pemeliharaan') !== $tutup;
        Setelan::simpan(['pemeliharaan' => $tutup ? '1' : '0'] + array_map(fn ($v) => (string) $v, $d));
        JejakAdmin::catat('ubah_pengaturan', 'ok', null, $berubah ? ($tutup ? 'layanan ditutup' : 'layanan dibuka') : null);

        return redirect('/admin/pengaturan')->with('dialog', ['ikon' => 'success', 'judul' => 'Pengaturan disimpan', 'teks' => $tutup ? 'Layanan pemohon sekarang ditutup sementara.' : '']);
    }

    public function simpanPersyaratan(Request $request)
    {
        $d = $request->validate([
            'daftar' => 'present|array|max:20',
            'daftar.*.nama' => 'required|string|max:80',
            'daftar.*.berkas' => 'required|array|min:1|max:25',
            'daftar.*.berkas.*' => 'required|string|max:150',
        ], [
            'daftar.*' => 'Maksimal 20 jenis permohonan.',
            'daftar.*.nama.*' => 'Isi nama setiap permohonan, maksimal 80 huruf.',
            'daftar.*.berkas.max' => 'Maksimal 25 berkas untuk satu permohonan.',
            'daftar.*.berkas.*' => 'Isi minimal satu berkas untuk setiap permohonan.',
            'daftar.*.berkas.*.*' => 'Satu berkas maksimal 150 huruf.',
        ]);
        $json = json_encode(array_map(fn ($p) => ['nama' => $p['nama'], 'berkas' => array_values($p['berkas'])], array_values($d['daftar'])), JSON_UNESCAPED_UNICODE);
        if (strlen($json) > 20000) { // setelah dienkripsi harus muat di kolom TEXT
            throw ValidationException::withMessages(['daftar' => 'Daftar persyaratan terlalu panjang. Ringkas beberapa tulisannya.']);
        }
        Setelan::simpan(['persyaratan' => $json]);
        JejakAdmin::catat('ubah_persyaratan', 'ok', null, count($d['daftar']) . ' permohonan');

        return redirect('/admin/pengaturan')->with('dialog', ['ikon' => 'success', 'judul' => 'Persyaratan disimpan', 'teks' => 'Pemohon langsung melihat daftar yang baru.']);
    }

    /** Sesi yang ditinggal terbuka tidak cukup untuk mengubah koneksi API. */
    private function cekSandi(Request $request, #[\SensitiveParameter] string $sandi): void
    {
        $admin = $request->attributes->get('admin');
        if (RateLimiter::hit("ak:{$admin->id}", 900) > 10 || !Hash::check($sandi, $admin->sandi)) {
            JejakAdmin::catat('konfirmasi_sandi', 'ditolak');
            throw ValidationException::withMessages(['sandi' => 'Kata sandi salah, atau terlalu banyak percobaan.']);
        }
        RateLimiter::clear("ak:{$admin->id}");
    }
}
