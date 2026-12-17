<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use Inertia\Inertia;
use RuntimeException;

/** SINDEN menolak permintaan, atau tidak terjangkau (kode "gangguan"). */
class SindenGagal extends RuntimeException
{
    public const GANGGUAN = 'gangguan';

    public function __construct(public readonly string $kode, public readonly array $data = [])
    {
        parent::__construct("SINDEN: {$kode}");
    }

    public function gangguan(): bool
    {
        return $this->kode === self::GANGGUAN;
    }

    /** @return array{ikon: string, judul: string, teks: string} */
    public function dialog(): array
    {
        [$ikon, $judul, $teks] = match ($this->kode) {
            'belum_terinput', 'not_found' => ['warning', 'Mohon maaf data anda belum terinput', 'Periksa kembali nomor dan tanggal lahir, atau hubungi petugas.'],
            'terkunci' => ['warning', 'Terlalu banyak percobaan', 'Coba lagi dalam ' . self::lama((int) ($this->data['tunggu'] ?? 900)) . ', atau hubungi petugas untuk membuka kunci.'],
            'akses_berakhir' => ['info', 'Sesi berakhir', 'Silakan masuk lagi.'],
            'akses_terbatas' => ['info', 'Masuk untuk membuka layanan ini', 'QR dari petugas hanya untuk mengunggah foto. Masuk dengan nomor identitas dan tanggal lahir.'],
            'link_tidak_berlaku', 'izin_tidak_berlaku' => ['warning', 'Link sudah tidak berlaku', 'Minta link baru kepada petugas.'],
            'sudah_terkirim' => ['success', ($this->data['oleh'] ?? null) === 'petugas' ? 'Foto sudah diunggah Petugas' : 'Foto sudah diterima', 'Anda tidak perlu mengunggah foto lagi.'],
            'data_berubah' => ['info', 'Data baru saja diperbarui petugas', 'Periksa kembali data terbaru di halaman ini.'],
            'tidak_bisa_ditinjau' => ['info', 'Pemeriksaan sudah ditutup', 'SKHPP ini sudah diproses petugas. Hubungi petugas bila masih ada yang salah.'],
            'chat_berakhir' => ['info', 'Percakapan sudah berakhir', 'Silakan mulai percakapan baru.'],
            'pratinjau_berakhir' => ['info', 'Pratinjau sudah berakhir', 'Pratinjau SC hanya tersedia 2 x 24 jam.'],
            default => ['error', 'Layanan sedang gangguan', 'Data Anda aman. Coba lagi beberapa saat lagi.'],
        };

        return compact('ikon', 'judul', 'teks');
    }

    private static function lama(int $detik): string
    {
        $menit = (int) ceil($detik / 60);

        return $menit < 60 ? "{$menit} menit" : (int) ceil($menit / 60) . ' jam';
    }

    public function render(Request $request)
    {
        // Pembaruan otomatis: halaman yang sedang dibaca tetap tampil, dicoba lagi beberapa detik kemudian.
        if ($this->gangguan() && $request->hasHeader('X-Pantau')) {
            return response('', 503);
        }
        if ($this->kode === 'akses_berakhir') {
            $request->session()->invalidate();
            Inertia::clearHistory();
            return redirect('/')->with('dialog', $this->dialog());
        }
        // Halaman yang gagal dimuat tidak dialihkan ke halaman lain yang juga butuh SINDEN (bisa berputar terus).
        if ($request->isMethod('get') && $this->gangguan()) {
            return Inertia::render('Galat', ['kode' => 503])->toResponse($request)->setStatusCode(503);
        }

        return ($request->isMethod('get') ? redirect('/beranda') : back())->with('dialog', $this->dialog());
    }
}
