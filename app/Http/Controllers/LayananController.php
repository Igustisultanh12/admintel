<?php

namespace App\Http\Controllers;

use App\Exceptions\SindenGagal;
use App\Models\AntreanFoto;
use App\Services\Sinden;
use App\Support\Jejak;
use App\Support\OlahFoto;
use App\Support\PemindaiFoto;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

/** Tiga layanan pemohon: Tracking SC, Upload foto SKHPP, dan Review data SKHPP. */
class LayananController extends Controller
{
    /** Setelah sekian berkas mencurigakan, upload pemohon itu ditutup sementara. */
    private const MAKS_MENCURIGAKAN = 3;
    private const BLOKIR_DETIK = 3600;
    private const ATURAN_FOTO = 'required|file|mimes:jpeg,jpg,png|max:10240';

    public function __construct(private readonly Sinden $sinden)
    {
    }

    // ---------------------------------------------------------------- Tracking SC

    public function sc(Request $request)
    {
        $data = $this->sinden->sc($this->akses($request));
        if ($data['pengajuan'] === []) {
            throw new SindenGagal('belum_terinput');
        }
        Jejak::catat('lihat_sc');

        return Inertia::render('TrackingSc', $data);
    }

    public function scPratinjau(Request $request, int $id)
    {
        $pdf = $this->sinden->scPratinjau($this->akses($request), $id);
        Jejak::catat('pratinjau_sc');

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="PRATINJAU_SC.pdf"']);
    }

    // ---------------------------------------------------------------- Upload foto SKHPP

    public function foto(Request $request)
    {
        $daftar = $this->sinden->foto($this->akses($request));
        if ($daftar === []) {
            if ($request->session()->get('dari_qr')) {
                $request->session()->invalidate();
                return redirect('/')->with('dialog', (new SindenGagal('link_tidak_berlaku'))->dialog());
            }
            throw new SindenGagal('belum_terinput');
        }
        // Izin unggah tetap di sesi server; browser hanya tahu id dan labelnya.
        $request->session()->put('izin_foto', collect($daftar)->filter(fn ($f) => $f['izin'])->mapWithKeys(fn ($f) => [$f['id'] => ['izin' => $f['izin'], 'jumlah' => count($f['label'])]])->all());
        $antrean = AntreanFoto::whereIn('permintaan_id', array_column($daftar, 'id'))->pluck('status', 'permintaan_id');

        return Inertia::render('UploadFoto', [
            'permintaan' => array_map(fn ($f) => [
                'id' => $f['id'],
                'nama' => $f['nama'],
                'label' => $f['label'],
                'status' => match (true) {
                    $f['status'] === 'foto_diterima' => ($f['oleh'] ?? null) === 'petugas' ? 'petugas' : 'terkirim',
                    // Sudah terkirim tetapi SINDEN meminta lagi: petugas menekan "Minta foto ulang".
                    ($antrean[$f['id']] ?? null) === 'terkirim' => 'ulang',
                    default => $antrean[$f['id']] ?? 'baru',
                },
            ], $daftar),
        ]);
    }

    public function kirimFoto(Request $request, int $id)
    {
        $izin = $request->session()->get("izin_foto.{$id}");
        if (!$izin) {
            throw new SindenGagal('izin_tidak_berlaku');
        }
        $isian = $izin['jumlah'] > 1 ? ['foto_1', 'foto_2'] : ['foto_1'];
        if ($tolak = $this->tolakMencurigakan($request, $isian)) {
            return $tolak;
        }
        $request->validate(array_fill_keys($isian, self::ATURAN_FOTO), [
            '*.required' => 'Pilih foto terlebih dahulu.',
            '*.mimes' => 'Berkas harus berupa foto JPG atau PNG.',
            '*.max' => 'Ukuran foto maksimal 10 MB.',
            '*.uploaded' => 'Foto gagal diunggah. Coba lagi atau pilih foto lain.',
        ]);
        $foto = array_map(fn ($n) => OlahFoto::bersihkan($request->file($n), $n), $isian);

        $hasil = AntreanFoto::taruh($id, $izin['izin'], $foto)->kirim($this->sinden);
        Jejak::catat('kirim_foto', $hasil);

        return redirect('/upload-foto')->with('dialog', match ($hasil) {
            'terkirim' => ['ikon' => 'success', 'judul' => 'Foto terkirim', 'teks' => 'Petugas akan memeriksa foto Anda.'],
            'menunggu' => ['ikon' => 'info', 'judul' => 'Foto sedang dikirim', 'teks' => 'Jaringan ke server sedang lambat. Foto tersimpan terenkripsi dan dikirim otomatis. Anda boleh menutup halaman ini.'],
            default => (new SindenGagal('izin_tidak_berlaku'))->dialog(),
        });
    }

    /** Diperiksa sebelum foto dibuka atau disimpan. Yang mencurigakan tidak diproses sama sekali, dan tercatat di log admin. */
    private function tolakMencurigakan(Request $request, array $isian)
    {
        $kunci = 'foto-mencurigakan:' . ($request->session()->get('sidik') ?? Jejak::sidik($request->session()->get('akses')));
        $diblokir = ['ikon' => 'error', 'judul' => 'Upload foto diblokir sementara', 'teks' => 'Beberapa berkas Anda terdeteksi berbahaya. Coba lagi nanti atau hubungi petugas.'];
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_MENCURIGAKAN)) {
            return redirect('/upload-foto')->with('dialog', $diblokir);
        }
        foreach ($isian as $n) {
            $file = $request->file($n);
            $temuan = $file instanceof UploadedFile && $file->isValid() ? PemindaiFoto::temuan($file) : null;
            if (!$temuan) {
                continue;
            }
            Jejak::catat('foto_mencurigakan', $temuan);
            $jumlah = RateLimiter::hit($kunci, self::BLOKIR_DETIK);

            return redirect('/upload-foto')->with('dialog', $jumlah >= self::MAKS_MENCURIGAKAN ? $diblokir : [
                'ikon' => 'error', 'judul' => 'Foto ditolak',
                'teks' => 'Berkas ini berisi data yang tidak semestinya ada di dalam foto. Ambil foto baru dengan kamera HP, lalu kirim lagi.',
            ]);
        }

        return null;
    }

    // ---------------------------------------------------------------- Review data SKHPP

    public function skhpp(Request $request)
    {
        $daftar = $this->sinden->skhpp($this->akses($request));
        if ($daftar === []) {
            throw new SindenGagal('belum_terinput');
        }
        Jejak::catat('lihat_skhpp');

        return Inertia::render('ReviewSkhpp', ['daftar' => $daftar]);
    }

    public function tinjauan(Request $request, int $id)
    {
        $d = $request->validate([
            'versi' => 'required|string|size:64',
            'hasil' => 'required|in:benar,koreksi',
            'koreksi' => 'required_if:hasil,koreksi|array|max:15',
            'koreksi.*.kunci' => 'required|string|max:30',
            'koreksi.*.isi' => 'required|string|max:500',
        ], ['koreksi.*' => 'Tulis data yang benar untuk setiap bagian yang dipilih (maksimal 500 huruf).']);
        $this->sinden->tinjauan($this->akses($request), $id, $d);
        Jejak::catat('tinjau_skhpp', $d['hasil']);

        return redirect('/review-skhpp')->with('dialog', $d['hasil'] === 'benar'
            ? ['ikon' => 'success', 'judul' => 'Data dinyatakan benar', 'teks' => 'Terima kasih sudah memeriksa data Anda.']
            : ['ikon' => 'success', 'judul' => 'Koreksi terkirim', 'teks' => 'Petugas akan memperbaiki data Anda. Periksa lagi setelah diperbaiki.']);
    }

    private function akses(Request $request): string
    {
        return (string) $request->session()->get('akses');
    }
}
