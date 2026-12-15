<?php

namespace App\Http\Middleware;

use App\Support\Merek;
use App\Support\Setelan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        // Data halaman di riwayat browser terenkripsi; setelah keluar, tombol Kembali tidak bisa membukanya lagi.
        Inertia::encryptHistory();

        return [
            ...parent::share($request),
            // Ditampilkan sebagai SweetAlert oleh resources/js/dialog.js
            'dialog' => fn () => $request->session()->get('dialog'),
            'masuk' => fn () => $request->session()->has('akses'),
            'dariQr' => fn () => (bool) $request->session()->get('dari_qr'),
            'menitDiam' => (int) config('session.lifetime'),
            'kontak' => fn () => ['nama' => Setelan::ambil('kontak_nama'), 'wa' => Setelan::ambil('kontak_wa') ?: null],
            'logo' => fn () => Merek::url('logo'),
            'ikon' => fn () => Merek::ikon(),
            'pengumuman' => fn () => Setelan::ambil('pengumuman') ?: null,
            'admin' => fn () => $request->attributes->get('admin')?->only(['nama', 'harus_ganti_sandi']),
        ];
    }
}
