<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Support\Jejak;
use Closure;
use Illuminate\Http\Request;

/** Admin sudah lolos sandi + kode Google Authenticator. */
class SesiAdmin
{
    private const MAKS_JAM = 8;

    public function handle(Request $request, Closure $next)
    {
        $s = $request->session()->get('admin');
        $admin = $s ? Admin::find($s['id']) : null;
        $kini = now()->timestamp;
        $sah = $admin && hash_equals($admin->capSesi(), $s['cap'])
            && $kini - $s['aktif'] < config('session.lifetime') * 60 && $kini - $s['mulai'] < self::MAKS_JAM * 3600;
        if (!$sah) {
            $request->session()->forget('admin');
            $balik = redirect('/admin/masuk');
            return $s ? $balik->with('dialog', ['ikon' => 'info', 'judul' => 'Sesi berakhir', 'teks' => 'Silakan masuk lagi.']) : $balik;
        }
        // Pembaruan otomatis halaman monitoring bukan tanda admin masih di depan layar.
        if (!Jejak::pantau()) {
            $request->session()->put('admin.aktif', $kini);
        }
        $request->attributes->set('admin', $admin);

        if ($admin->harus_ganti_sandi && !$request->is('admin/sandi', 'admin/keluar')) {
            return redirect('/admin/sandi');
        }

        return $next($request);
    }
}
