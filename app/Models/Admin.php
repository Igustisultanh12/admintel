<?php

namespace App\Models;

use App\Support\Jejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Akun panel /admin. Dibuat dan direset hanya lewat perintah server: php artisan admintel:admin */
class Admin extends Model
{
    protected $table = 'admin';

    protected $fillable = ['nama', 'username', 'sandi', 'harus_ganti_sandi', 'totp_rahasia', 'totp_langkah', 'masuk_terakhir'];

    protected $hidden = ['sandi', 'totp_rahasia', 'totp_langkah'];

    protected $casts = ['sandi' => 'hashed', 'harus_ganti_sandi' => 'boolean', 'totp_rahasia' => 'encrypted', 'masuk_terakhir' => 'datetime'];

    /** Disimpan di sesi: ganti/reset sandi atau Authenticator langsung mengeluarkan semua sesi lama. */
    public function capSesi(): string
    {
        return (string) Jejak::sidik($this->sandi . '|' . $this->totp_rahasia);
    }

    /** Sandi sementara baru, dan Google Authenticator dipasang ulang. Sandi hanya ditampilkan sekali. */
    public function reset(): string
    {
        $sandi = Str::password(14, symbols: false);
        $this->fill(['sandi' => $sandi, 'harus_ganti_sandi' => true, 'totp_rahasia' => null, 'totp_langkah' => null])->save();

        return $sandi;
    }
}
