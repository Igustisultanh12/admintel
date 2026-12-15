<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\Jejak;
use App\Support\JejakAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use PragmaRX\Google2FA\Google2FA;

/** Masuk admin: nama pengguna + sandi, lalu kode 6 angka dari Google Authenticator. */
class MasukController extends Controller
{
    private const MASA_VERIFIKASI = 300;

    public function form(Request $request)
    {
        return $request->session()->has('admin') ? redirect('/admin') : Inertia::render('Admin/Masuk');
    }

    public function masuk(Request $request)
    {
        $d = $request->validate(['username' => 'required|string|max:50', 'sandi' => 'required|string|max:200'], ['*.required' => 'Isi nama pengguna dan kata sandi.']);
        $u = mb_strtolower(trim($d['username']));
        $ip = Jejak::sidik($request->ip());
        // Per nama+IP ketat; per nama saja longgar supaya orang luar tidak mudah mengunci akun admin.
        $batas = ['au:' . Jejak::sidik("{$u}|{$ip}") => 5, "ai:{$ip}" => 20, 'an:' . Jejak::sidik($u) => 50];
        $this->batasi($batas);

        $admin = Admin::where('username', $u)->first();
        // Nama yang tidak ada tetap menghitung hash, jadi lama jawabannya tidak membocorkan nama mana yang ada.
        $cocok = $admin ? Hash::check($d['sandi'], $admin->sandi) : !Hash::make($d['sandi']);
        if (!$cocok) {
            JejakAdmin::catat('masuk', 'ditolak', $admin);
            throw ValidationException::withMessages(['username' => 'Nama pengguna atau kata sandi salah.']);
        }
        // Sandi benar: percobaan ini bukan kesalahan.
        foreach (array_keys($batas) as $k) {
            RateLimiter::decrement($k, 900);
        }
        $request->session()->regenerate();
        $request->session()->put('admin_tunggu', ['id' => $admin->id, 'cap' => $admin->capSesi(), 'waktu' => now()->timestamp]);

        return redirect('/admin/verifikasi');
    }

    public function formVerifikasi(Request $request, Google2FA $totp)
    {
        $admin = $this->menunggu($request);
        if (!$admin) {
            return redirect('/admin/masuk');
        }
        if ($admin->totp_rahasia) {
            return Inertia::render('Admin/Verifikasi', ['pasang' => null]);
        }
        $rahasia = $request->session()->get('admin_tunggu.rahasia') ?: $totp->generateSecretKey(32);
        $request->session()->put('admin_tunggu.rahasia', $rahasia);

        return Inertia::render('Admin/Verifikasi', ['pasang' => ['rahasia' => $rahasia, 'qr' => $totp->getQRCodeUrl('ADMINTEL', $admin->username, $rahasia)]]);
    }

    public function verifikasi(Request $request, Google2FA $totp)
    {
        $admin = $this->menunggu($request);
        if (!$admin) {
            return redirect('/admin/masuk')->with('dialog', ['ikon' => 'info', 'judul' => 'Waktu habis', 'teks' => 'Masuk lagi dengan kata sandi Anda.']);
        }
        $this->batasi(["at:{$admin->id}" => 6], 'kode');

        $kode = (string) preg_replace('/\D/', '', (string) $request->input('kode'));
        $rahasia = $admin->totp_rahasia ?: $request->session()->get('admin_tunggu.rahasia');
        $langkah = $rahasia && strlen($kode) === 6 ? $totp->verifyKeyNewer($rahasia, $kode, (int) $admin->totp_langkah, 1) : false;
        if ($langkah === false) {
            JejakAdmin::catat('verifikasi', 'ditolak', $admin);
            throw ValidationException::withMessages(['kode' => 'Kode salah atau sudah dipakai. Tunggu kode berikutnya di Google Authenticator.']);
        }
        $admin->update(['totp_rahasia' => $rahasia, 'totp_langkah' => is_int($langkah) ? $langkah : $totp->getTimestamp(), 'masuk_terakhir' => now()]);
        RateLimiter::clear("at:{$admin->id}");

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        self::mulai($request, $admin);
        JejakAdmin::catat('masuk', 'ok', $admin);

        return redirect('/admin');
    }

    public function keluar(Request $request)
    {
        JejakAdmin::catat('keluar');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return redirect('/admin/masuk');
    }

    public function formSandi()
    {
        return Inertia::render('Admin/Sandi');
    }

    public function gantiSandi(Request $request)
    {
        $admin = $request->attributes->get('admin');
        $this->batasi(["as:{$admin->id}" => 10], 'sandi_lama');
        $d = $request->validate([
            'sandi_lama' => 'required|string',
            'sandi_baru' => ['required', 'string', 'max:200', 'confirmed', 'different:sandi_lama', Password::min(12)->mixedCase()->numbers()],
        ], [
            'sandi_lama.required' => 'Isi kata sandi sekarang.',
            'sandi_baru.required' => 'Isi kata sandi baru.',
            'sandi_baru.confirmed' => 'Ulangi kata sandi baru dengan sama persis.',
            'sandi_baru.different' => 'Kata sandi baru harus berbeda.',
            'sandi_baru.min' => 'Minimal 12 karakter, berisi huruf besar, huruf kecil, dan angka.',
        ]);
        if (!Hash::check($d['sandi_lama'], $admin->sandi)) {
            throw ValidationException::withMessages(['sandi_lama' => 'Kata sandi sekarang salah.']);
        }
        $admin->update(['sandi' => $d['sandi_baru'], 'harus_ganti_sandi' => false]);
        $request->session()->regenerate();
        self::mulai($request, $admin);
        JejakAdmin::catat('ganti_sandi');

        return redirect('/admin')->with('dialog', ['ikon' => 'success', 'judul' => 'Kata sandi diganti', 'teks' => 'Perangkat lain yang memakai akun ini sudah dikeluarkan.']);
    }

    private static function mulai(Request $request, Admin $admin): void
    {
        $kini = now()->timestamp;
        $request->session()->put('admin', ['id' => $admin->id, 'cap' => $admin->capSesi(), 'mulai' => $kini, 'aktif' => $kini]);
    }

    private function menunggu(Request $request): ?Admin
    {
        $t = $request->session()->get('admin_tunggu');
        $admin = $t && now()->timestamp - $t['waktu'] < self::MASA_VERIFIKASI ? Admin::find($t['id']) : null;

        return $admin && hash_equals($admin->capSesi(), $t['cap']) ? $admin : null;
    }

    /** @param array<string, int> $batas kunci => jumlah per 15 menit. Dihitung sebelum dicocokkan. */
    private function batasi(array $batas, string $isian = 'username'): void
    {
        foreach ($batas as $k => $maks) {
            if (RateLimiter::hit($k, 900) > $maks) {
                throw ValidationException::withMessages([$isian => 'Terlalu banyak percobaan. Coba lagi dalam ' . max(1, (int) ceil(RateLimiter::availableIn($k) / 60)) . ' menit.']);
            }
        }
    }
}
