<?php

namespace App\Http\Middleware;

use App\Exceptions\SindenGagal;
use Closure;
use Illuminate\Http\Request;

/** Halaman yang butuh pemohon sudah masuk. "pemohon:penuh" menolak sesi dari QR (hanya untuk foto). */
class SesiPemohon
{
    public function handle(Request $request, Closure $next, ?string $jenis = null)
    {
        if (!$request->session()->has('akses')) {
            return (new SindenGagal('akses_berakhir'))->render($request);
        }
        if ($jenis === 'penuh' && $request->session()->get('dari_qr')) {
            return redirect('/')->with('dialog', (new SindenGagal('akses_terbatas'))->dialog());
        }

        return $next($request);
    }
}
