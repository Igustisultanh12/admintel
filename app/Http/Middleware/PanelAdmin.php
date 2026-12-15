<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/** Bila ADMIN_IP diisi, panel admin tidak terlihat (404) dari alamat lain. */
class PanelAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $izin = config('admintel.admin_ip');
        abort_if($izin !== [] && !IpUtils::checkIp((string) $request->ip(), $izin), 404);

        return $next($request);
    }
}
