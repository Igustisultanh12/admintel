<?php

namespace App\Http\Middleware;

use App\Support\Setelan;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Layanan pemohon ditutup sementara dari panel admin. Panel admin tetap bisa dibuka. */
class Pemeliharaan
{
    public function handle(Request $request, Closure $next)
    {
        if (!Setelan::nyala('pemeliharaan')) {
            return $next($request);
        }
        $teks = Setelan::ambil('pengumuman') ?: 'Layanan ditutup sementara. Silakan kembali beberapa saat lagi.';

        return Inertia::render('Galat', ['kode' => 503, 'judul' => 'Sedang pemeliharaan', 'teks' => $teks])->toResponse($request)->setStatusCode(503);
    }
}
