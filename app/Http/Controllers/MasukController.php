<?php

namespace App\Http\Controllers;

use App\Exceptions\SindenGagal;
use App\Services\Sinden;
use App\Support\Jejak;
use App\Support\Setelan;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MasukController extends Controller
{
    public function __construct(private readonly Sinden $sinden)
    {
    }

    public function form(Request $request)
    {
        // Sesi dari QR boleh masuk penuh dengan nomor + tanggal lahir.
        return $request->session()->has('akses') && !$request->session()->get('dari_qr') ? redirect('/beranda') : Inertia::render('Masuk');
    }

    /** Terbuka tanpa masuk: hanya daftar berkas, tidak ada data pemohon. */
    public function persyaratan()
    {
        return Inertia::render('Persyaratan', ['daftar' => Setelan::persyaratan()]);
    }

    public function masuk(Request $request)
    {
        $d = $request->validate([
            'nomor' => 'required|string|max:50',
            'tanggal_lahir' => 'required|date_format:Y-m-d|before:today',
        ], [
            'nomor.required' => 'Isi NIK, NRP, NIP, atau NIM Anda.',
            'nomor.max' => 'Nomor terlalu panjang.',
            'tanggal_lahir.*' => 'Isi tanggal lahir dengan benar.',
        ]);
        $sidik = Jejak::sidikNomor($d['nomor']);
        try {
            $token = $this->sinden->masuk($d['nomor'], $d['tanggal_lahir'], $request->ip());
        } catch (SindenGagal $e) {
            Jejak::catat('masuk', $e->kode, $sidik);
            throw $e;
        }
        $this->mulaiSesi($request, $token, false, $sidik);
        Jejak::catat('masuk');

        return redirect('/beranda');
    }

    /** QR/link petugas: /foto#token. Token dibaca browser lalu dikirim lewat POST, jadi tidak pernah masuk log server. */
    public function halamanQr()
    {
        return Inertia::render('BukaQr');
    }

    public function qr(Request $request)
    {
        $d = $request->validate(['token' => 'required|string|max:100']);
        try {
            $token = $this->sinden->qr($d['token'], $request->ip());
        } catch (SindenGagal $e) {
            Jejak::catat('qr', $e->kode);
            return redirect('/')->with('dialog', $e->dialog());
        }
        $this->mulaiSesi($request, $token, true, null);
        Jejak::catat('qr');

        return redirect('/upload-foto');
    }

    public function keluar(Request $request)
    {
        if ($akses = $request->session()->get('akses')) {
            $this->sinden->keluar($akses);
            Jejak::catat('keluar');
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return redirect('/')->with('dialog', $request->boolean('otomatis')
            ? ['ikon' => 'info', 'judul' => 'Sesi berakhir', 'teks' => 'Anda keluar otomatis karena tidak ada aktivitas. Silakan masuk lagi.']
            : ['ikon' => 'success', 'judul' => 'Anda sudah keluar', 'teks' => 'Terima kasih.']);
    }

    public function beranda(Request $request)
    {
        return Inertia::render('Beranda', ['ringkasan' => $this->sinden->ringkasan($request->session()->get('akses'))]);
    }

    private function mulaiSesi(Request $request, #[\SensitiveParameter] string $token, bool $dariQr, ?string $sidik): void
    {
        $request->session()->invalidate(); // tidak ada sisa sesi orang lain di HP yang dipakai bergantian
        $request->session()->regenerateToken();
        $request->session()->put(['akses' => $token, 'dari_qr' => $dariQr, 'sidik' => $sidik]);
    }
}
