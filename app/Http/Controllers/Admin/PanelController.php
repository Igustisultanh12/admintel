<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SindenGagal;
use App\Http\Controllers\Controller;
use App\Models\AntreanFoto;
use App\Services\Sinden;
use App\Support\Jejak;
use App\Support\JejakAdmin;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Monitoring, log, dan antrean foto. Tidak ada data pribadi pemohon di halaman mana pun. */
class PanelController extends Controller
{
    private const LOG = [
        'pemohon' => ['log_akses', ['id', 'waktu', 'aksi', 'hasil', 'nomor_hmac', 'ip_hmac']],
        'api' => ['log_api', ['id', 'waktu', 'metode', 'jalur', 'status', 'hasil', 'durasi_ms']],
        'admin' => ['log_admin', ['id', 'waktu', 'admin', 'aksi', 'hasil', 'rincian', 'ip_hmac']],
    ];

    /** Hasil wajar (bukan "gagal"), mis. foto menunggu giliran atau jawaban review. */
    private const HASIL_BAIK = ['ok', 'benar', 'koreksi', 'terkirim', 'menunggu', 'sudah_terkirim'];

    public function monitoring(Sinden $sinden)
    {
        return Inertia::render('Admin/Monitoring', [
            'api' => fn () => self::statusApi($sinden),
            'perJam' => fn () => $this->perJam(),
            'hariIni' => fn () => $this->hariIni(),
            'antrean' => fn () => ['menunggu' => AntreanFoto::where('status', 'menunggu')->count(), 'gagal' => AntreanFoto::where('status', 'gagal')->count()],
            'gangguan' => fn () => DB::table('log_api')->where('gangguan', true)->latest('id')->limit(5)->get(['id', 'waktu', 'jalur', 'status', 'hasil'])->map($this->baris(...)),
            'server' => fn () => $this->server(),
            'diperbarui' => fn () => now()->toIso8601String(),
        ]);
    }

    /** Hasil uji koneksi, disimpan sebentar supaya halaman yang terbuka lama tidak membebani SINDEN. */
    private static function statusApi(Sinden $sinden): array
    {
        return Cache::remember('status-api', 25, function () use ($sinden) {
            $mulai = microtime(true);
            try {
                $k = $sinden->ping()['client'] ?? [];
            } catch (SindenGagal $e) {
                return ['terhubung' => false, 'sebab' => $e->data['sebab'] ?? 'tidak_terjangkau'];
            }
            $hak = $k['scopes'] ?? [];

            return [
                'terhubung' => true,
                'ms' => (int) round((microtime(true) - $mulai) * 1000),
                'klien' => $k['name'] ?? null,
                'berlaku_sampai' => $k['expires_at'] ?? null,
                'siap' => in_array('pemohon.access', $hak, true),
                // Kunci seharusnya hanya punya satu hak; hak lain bisa membuka data semua orang.
                'hak_lebih' => array_values(array_diff($hak, ['pemohon.access'])),
            ];
        });
    }

    public function periksaApi()
    {
        Cache::forget('status-api');

        return redirect('/admin');
    }

    private function perJam(): array
    {
        $awal = now()->subHours(23)->startOfHour();
        $data = DB::table('log_api')->where('jam', '>=', $awal->format('Y-m-d H'))
            ->selectRaw('jam, COUNT(*) as total, SUM(CASE WHEN gangguan = 1 THEN 1 ELSE 0 END) as gangguan, AVG(durasi_ms) as rata')->groupBy('jam')->get()->keyBy('jam');

        return array_map(function ($i) use ($awal, $data) {
            $j = $awal->copy()->addHours($i);
            $d = $data[$j->format('Y-m-d H')] ?? null;
            return ['jam' => $j->format('H.00'), 'berhasil' => $d ? $d->total - $d->gangguan : 0, 'gangguan' => (int) ($d->gangguan ?? 0), 'ms' => $d ? (int) round($d->rata) : null];
        }, range(0, 23));
    }

    private function hariIni(): array
    {
        $n = DB::table('log_akses')->where('waktu', '>=', today())->selectRaw('aksi, hasil, COUNT(*) as jumlah')->groupBy('aksi', 'hasil')->get();
        $jumlah = fn (string $aksi, ?string $hasil = null) => (int) $n->where('aksi', $aksi)->when($hasil, fn ($q) => $q->where('hasil', $hasil))->sum('jumlah');

        return [
            'masuk' => $jumlah('masuk', 'ok') + $jumlah('qr', 'ok'),
            'ditolak' => (int) $n->whereIn('aksi', ['masuk', 'qr'])->whereNotIn('hasil', self::HASIL_BAIK)->sum('jumlah'),
            'foto' => $jumlah('kirim_foto', 'terkirim'),
            'review' => $jumlah('tinjau_skhpp'),
            'mencurigakan' => $jumlah('foto_mencurigakan'),
        ];
    }

    private function server(): array
    {
        $denyut = Cache::get('denyut-jadwal');
        $bebas = @disk_free_space(storage_path());

        return [
            'jadwal_jalan' => $denyut !== null && now()->timestamp - $denyut < 180,
            'disk_gb' => $bebas ? round($bebas / 1024 ** 3, 1) : null,
            'https' => str_starts_with((string) config('app.url'), 'https://'),
            'debug' => (bool) config('app.debug'),
            'exif' => function_exists('exif_read_data'),
        ];
    }

    // ---------------------------------------------------------------- log

    public function log(Request $request, string $jenis = 'pemohon')
    {
        [$tabel, $kolom] = self::LOG[$jenis];
        $f = $request->validate(['hasil' => 'nullable|in:baik,gagal', 'tanggal' => 'nullable|date_format:Y-m-d', 'semua' => 'nullable|in:1', 'jejak' => 'nullable|string|size:64|alpha_num']);

        $q = DB::table($tabel)->latest('id');
        if (empty($f['semua'])) {
            self::pentingSaja($q, $jenis);
        }
        match ($f['hasil'] ?? null) {
            'baik' => $q->whereIn('hasil', self::HASIL_BAIK),
            'gagal' => $q->whereNotIn('hasil', self::HASIL_BAIK),
            default => null,
        };
        if ($t = $f['tanggal'] ?? null) {
            $q->whereBetween('waktu', ["{$t} 00:00:00", "{$t} 23:59:59"]);
        }
        if ($jenis === 'pemohon' && ($f['jejak'] ?? null)) {
            $q->where('nomor_hmac', $f['jejak']);
        }

        return Inertia::render('Admin/Log', [
            'jenis' => $jenis,
            'saring' => (object) array_filter($f),
            'log' => $q->simplePaginate(40, $kolom)->withQueryString()->through($this->baris(...)),
        ]);
    }

    /** Yang perlu diketahui admin. Buka halaman, keluar-masuk biasa, dan panggilan API yang lancar tidak ditampilkan. */
    private static function pentingSaja(Builder $q, string $jenis): void
    {
        match ($jenis) {
            'pemohon' => $q->where(fn ($w) => $w->whereIn('aksi', ['kirim_foto', 'tinjau_skhpp', 'foto_mencurigakan'])->orWhereIn('hasil', ['terkunci', 'gangguan'])),
            'api' => $q->where('gangguan', true),
            'admin' => $q->whereNotIn('aksi', ['keluar', 'cari_nomor']),
        };
    }

    /** Nomor identitas dikirim lewat POST lalu diganti HMAC, supaya tidak pernah muncul di URL atau log server. */
    public function cariNomor(Request $request)
    {
        $d = $request->validate(['nomor' => 'required|string|max:50'], ['nomor.*' => 'Isi nomor identitas pemohon.']);
        JejakAdmin::catat('cari_nomor');

        return redirect('/admin/log/pemohon?semua=1&jejak=' . Jejak::sidikNomor($d['nomor']));
    }

    private function baris(object $b): object
    {
        $b->waktu = Carbon::parse($b->waktu)->toIso8601String();
        // Delapan huruf cukup untuk membedakan alamat satu dari yang lain.
        if (property_exists($b, 'ip_hmac')) {
            $b->ip = $b->ip_hmac ? substr($b->ip_hmac, 0, 8) : null;
            unset($b->ip_hmac);
        }
        return $b;
    }

    // ---------------------------------------------------------------- antrean foto

    public function antrean()
    {
        return Inertia::render('Admin/Antrean', [
            'daftar' => AntreanFoto::latest('created_at')->limit(100)->get()->map(fn ($a) => [
                'id' => $a->id,
                'permintaan' => $a->permintaan_id,
                'status' => $a->status,
                'percobaan' => $a->percobaan,
                'dibuat' => $a->created_at->toIso8601String(),
                'batas' => $a->status === 'menunggu' ? $a->kedaluwarsa_at?->toIso8601String() : null,
            ]),
        ]);
    }

    public function kirimAntrean(AntreanFoto $antrean, Sinden $sinden)
    {
        abort_if($antrean->status !== 'menunggu', 404);
        $hasil = $antrean->kirim($sinden);
        JejakAdmin::catat('kirim_antrean', $hasil, null, "permintaan {$antrean->permintaan_id}");

        return redirect('/admin/antrean')->with('dialog', match ($hasil) {
            'terkirim' => ['ikon' => 'success', 'judul' => 'Foto terkirim', 'teks' => 'Foto sudah masuk ke SINDEN.'],
            'menunggu' => ['ikon' => 'warning', 'judul' => 'Belum terkirim', 'teks' => 'SINDEN masih belum terjangkau. Foto tetap di antrean.'],
            default => ['ikon' => 'error', 'judul' => 'Foto ditolak SINDEN', 'teks' => 'Izin unggahnya sudah tidak berlaku. Pemohon perlu mengirim ulang.'],
        });
    }

    public function hapusAntrean(AntreanFoto $antrean)
    {
        JejakAdmin::catat('hapus_antrean', 'ok', null, "permintaan {$antrean->permintaan_id}, {$antrean->status}");
        $antrean->buang();

        return redirect('/admin/antrean')->with('dialog', ['ikon' => 'success', 'judul' => 'Dihapus dari antrean', 'teks' => '']);
    }
}
