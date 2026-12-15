<?php

namespace App\Services;

use App\Exceptions\SindenGagal;
use App\Support\Jejak;
use App\Support\Setelan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Satu-satunya jalan ke data SINDEN (docs/API_V1.md bagian 6 di repo SINDEN). Dipanggil dari server saja;
 * kunci API dan token akses tidak pernah dikirim ke browser.
 */
class Sinden
{
    /** @return string token akses */
    public function masuk(#[\SensitiveParameter] string $nomor, #[\SensitiveParameter] string $tanggalLahir, ?string $ip): string
    {
        return $this->json(fn ($h) => $h->withHeaders(['X-Pemohon-Ip' => (string) $ip])
            ->post('/pemohon/masuk', ['nomor' => $nomor, 'tanggal_lahir' => $tanggalLahir]))['token'];
    }

    /** @return string token akses yang hanya membuka satu permintaan foto */
    public function qr(#[\SensitiveParameter] string $token, ?string $ip): string
    {
        return $this->json(fn ($h) => $h->withHeaders(['X-Pemohon-Ip' => (string) $ip])->post('/pemohon/qr', ['token' => $token]))['token'];
    }

    /** Uji koneksi dan lihat hak kunci API. Tanpa argumen: koneksi yang sedang dipakai. */
    public function ping(?string $url = null, #[\SensitiveParameter] ?string $kunci = null): array
    {
        return (array) $this->kirim(fn ($h) => $h->timeout(8)->get('/ping'), $url, $kunci)->json();
    }

    public function keluar(#[\SensitiveParameter] string $akses): void
    {
        try {
            $this->json(fn ($h) => $h->withHeaders(['X-Pemohon-Akses' => $akses])->post('/pemohon/keluar'));
        } catch (SindenGagal) {
            // Token akan habis sendiri; keluar dari ADMINTEL tidak boleh gagal karenanya.
        }
    }

    public function ringkasan(#[\SensitiveParameter] string $akses): array
    {
        return $this->ambil($akses, '/pemohon/ringkasan');
    }

    public function sc(#[\SensitiveParameter] string $akses): array
    {
        return $this->ambil($akses, '/pemohon/sc');
    }

    public function scPratinjau(#[\SensitiveParameter] string $akses, int $id): string
    {
        return $this->kirim(fn ($h) => $h->withHeaders(['X-Pemohon-Akses' => $akses])->get("/pemohon/sc/{$id}/pratinjau"))->body();
    }

    public function foto(#[\SensitiveParameter] string $akses): array
    {
        return $this->ambil($akses, '/pemohon/foto');
    }

    /** @param list<string> $foto isi JPEG */
    public function unggahFoto(int $id, #[\SensitiveParameter] string $izin, array $foto): void
    {
        $this->json(function (PendingRequest $h) use ($id, $izin, $foto) {
            foreach (array_values($foto) as $i => $isi) {
                $h->attach('foto_' . ($i + 1), $isi, 'foto_' . ($i + 1) . '.jpg', ['Content-Type' => 'image/jpeg']);
            }
            return $h->withHeaders(['X-Pemohon-Izin' => $izin])->post("/pemohon/foto/{$id}");
        });
    }

    public function skhpp(#[\SensitiveParameter] string $akses): array
    {
        return $this->ambil($akses, '/pemohon/skhpp');
    }

    public function tinjauan(#[\SensitiveParameter] string $akses, int $id, array $isi): void
    {
        $this->json(fn ($h) => $h->withHeaders(['X-Pemohon-Akses' => $akses])->post("/pemohon/skhpp/{$id}/tinjauan", $isi));
    }

    /** @return array{chat: ?array} */
    public function chat(#[\SensitiveParameter] ?string $akses, #[\SensitiveParameter] ?string $token): array
    {
        return $this->json(fn ($h) => $h->withHeaders($this->pengenalChat($akses, $token))->get('/pemohon/chat'));
    }

    /** @return array{token: ?string, chat: array} token hanya terisi untuk percakapan tamu yang baru dibuat */
    public function kirimChat(#[\SensitiveParameter] ?string $akses, #[\SensitiveParameter] ?string $token, array $isi): array
    {
        return $this->json(fn ($h) => $h->withHeaders($this->pengenalChat($akses, $token))->post('/pemohon/chat', $isi));
    }

    private function pengenalChat(?string $akses, ?string $token): array
    {
        return $akses ? ['X-Pemohon-Akses' => $akses] : ($token ? ['X-Pemohon-Chat' => $token] : []);
    }

    // ---------------------------------------------------------------- bantuan

    private function ambil(string $akses, string $jalur): array
    {
        return $this->json(fn ($h) => $h->withHeaders(['X-Pemohon-Akses' => $akses])->get($jalur));
    }

    private function json(\Closure $panggil): array
    {
        return (array) $this->kirim($panggil)->json('data', []);
    }

    /** @param \Closure(PendingRequest): Response $panggil */
    private function kirim(\Closure $panggil, ?string $url = null, #[\SensitiveParameter] ?string $kunci = null): Response
    {
        $mulai = microtime(true);
        $tujuan = ['-', '-'];
        try {
            $r = $panggil(Http::baseUrl($url ?? (string) Setelan::ambil('sinden_url'))->withToken($kunci ?? (string) Setelan::ambil('sinden_kunci'))
                ->acceptJson()->connectTimeout(4)->timeout(20)->withoutRedirecting()
                ->beforeSending(function ($p) use (&$tujuan) {
                    $tujuan = [$p->method(), $p->url()];
                }));
        } catch (ConnectionException) {
            Log::warning('[SINDEN] tidak terjangkau');
            $this->catat($url, $tujuan, null, 'tidak_terjangkau', true, $mulai);
            throw new SindenGagal(SindenGagal::GANGGUAN, ['sebab' => 'tidak_terjangkau']);
        }
        if ($r->successful()) {
            $this->catat($url, $tujuan, $r->status(), 'ok', false, $mulai);
            return $r;
        }

        $kode = (string) $r->json('code', '');
        // Masalah konfigurasi/kunci API atau server: pemohon cukup tahu layanan sedang gangguan.
        $masalahLayanan = $kode === '' || $r->serverError()
            || in_array($kode, ['invalid_key', 'key_expired', 'client_inactive', 'ip_not_allowed', 'forbidden', 'rate_limited'], true);
        $this->catat($url, $tujuan, $r->status(), $kode ?: 'tanpa_kode', $masalahLayanan, $mulai);
        if ($masalahLayanan) {
            Log::error("[SINDEN] HTTP {$r->status()} " . ($kode ?: 'tanpa kode'));
            throw new SindenGagal(SindenGagal::GANGGUAN, ['sebab' => $kode ?: 'tanpa_kode']);
        }
        throw new SindenGagal($kode, (array) $r->json());
    }

    /** Untuk halaman Monitoring. Hanya jalur tanpa id; isi permintaan dan jawaban tidak dicatat. */
    private function catat(?string $urlUji, array $tujuan, ?int $status, string $hasil, bool $gangguan, float $mulai): void
    {
        $jalur = preg_replace(['#^.*/api/v1#', '/\d+/'], ['', '{id}'], (string) parse_url($tujuan[1], PHP_URL_PATH)) ?: '-';
        // Uji pengaturan baru bukan gangguan layanan; ping dan pembaruan otomatis yang lancar hanya akan memenuhi log.
        if ($urlUji !== null || (!$gangguan && ($jalur === '/ping' || Jejak::pantau()))) {
            return;
        }
        try {
            DB::table('log_api')->insert([
                'waktu' => now(), 'jam' => now()->format('Y-m-d H'), 'metode' => $tujuan[0], 'jalur' => mb_substr($jalur, 0, 80), 'status' => $status,
                'hasil' => mb_substr($hasil, 0, 40), 'gangguan' => $gangguan, 'durasi_ms' => (int) round((microtime(true) - $mulai) * 1000),
            ]);
        } catch (\Throwable $e) {
            Log::error('[LOG API] gagal mencatat: ' . $e::class);
        }
    }
}
