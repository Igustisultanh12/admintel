<?php

namespace App\Support;

use App\Models\Admin;
use Illuminate\Support\Facades\DB;

/** Apa yang dilakukan di panel admin. Isi kunci API dan sandi tidak pernah ikut dicatat. */
class JejakAdmin
{
    public static function catat(string $aksi, string $hasil = 'ok', ?Admin $admin = null, ?string $rincian = null): void
    {
        $admin ??= request()->attributes->get('admin');
        DB::table('log_admin')->insert([
            'waktu' => now(), 'admin' => $admin?->username, 'aksi' => $aksi, 'hasil' => $hasil,
            'rincian' => $rincian === null ? null : mb_substr($rincian, 0, 150), 'ip_hmac' => Jejak::sidik(request()->ip()),
        ]);
    }
}
