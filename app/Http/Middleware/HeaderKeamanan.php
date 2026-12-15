<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);
        $gambarMerek = $request->is('merek/*') && $response->isSuccessful(); // bukan data pribadi; boleh disimpan browser

        $response->headers->add([
            // style 'unsafe-inline': dibutuhkan SweetAlert2 dan bilah muat Inertia. Skrip tetap wajib nonce.
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; style-src 'self' 'unsafe-inline'; img-src 'self' blob: data:; "
                . "font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ] + ($gambarMerek ? [] : ['Cache-Control' => 'private, no-store, max-age=0']));
        // Di belakang Cloudflare/nginx koneksi terakhir bisa HTTP, jadi jangan hanya mengandalkan isSecure().
        if ($request->isSecure() || app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
