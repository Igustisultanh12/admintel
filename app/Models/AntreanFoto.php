<?php

namespace App\Models;

use App\Exceptions\SindenGagal;
use App\Services\Sinden;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Foto yang sedang dikirim ke SINDEN. Isinya AES-256-GCM di luar web root, dan dihapus begitu terkirim,
 * ditolak, atau lewat 24 jam. Yang tersisa hanya status pengirimannya.
 */
class AntreanFoto extends Model
{
    use HasUuids;

    public const MASA_JAM = 24;
    private const FOLDER = 'antrean';

    protected $table = 'antrean_foto';

    protected $fillable = ['permintaan_id', 'izin', 'status', 'percobaan', 'coba_lagi_at', 'kedaluwarsa_at'];

    protected $casts = ['izin' => 'encrypted', 'coba_lagi_at' => 'datetime', 'kedaluwarsa_at' => 'datetime'];

    /** @param list<string> $foto isi JPEG */
    public static function taruh(int $permintaanId, #[\SensitiveParameter] string $izin, array $foto): self
    {
        static::where('permintaan_id', $permintaanId)->get()->each->buang();

        $a = new self(['permintaan_id' => $permintaanId, 'izin' => $izin, 'status' => 'menunggu', 'percobaan' => 0,
            'coba_lagi_at' => now()->addMinute(), 'kedaluwarsa_at' => now()->addHours(self::MASA_JAM)]);
        $a->id = $a->newUniqueId();
        // Berkas dulu, baris kemudian: baris yang ada selalu punya berkas.
        Storage::disk('local')->put($a->berkas(), Crypt::encryptString(json_encode(array_map(base64_encode(...), $foto))))
            || throw new \RuntimeException('Antrean foto gagal ditulis.');
        $a->save();

        return $a;
    }

    /** Coba kirim sekali. Status akhirnya: terkirim, gagal, atau tetap menunggu bila SINDEN sedang gangguan. */
    public function kirim(Sinden $sinden): string
    {
        if ($this->kedaluwarsa_at->isPast()) {
            return $this->selesai('gagal');
        }
        try {
            $foto = array_map(base64_decode(...), json_decode(Crypt::decryptString((string) Storage::disk('local')->get($this->berkas())), true));
            $sinden->unggahFoto($this->permintaan_id, $this->izin, $foto);
        } catch (DecryptException) {
            return $this->selesai('gagal');
        } catch (SindenGagal $e) {
            if (!$e->gangguan()) {
                return $this->selesai('gagal');
            }
            $this->update(['percobaan' => $this->percobaan + 1, 'coba_lagi_at' => now()->addMinutes(min(30, 2 ** $this->percobaan))]);

            return 'menunggu';
        }

        return $this->selesai('terkirim');
    }

    private function selesai(string $status): string
    {
        Storage::disk('local')->delete($this->berkas());
        $this->update(['status' => $status, 'izin' => null]);

        return $status;
    }

    public function buang(): void
    {
        Storage::disk('local')->delete($this->berkas());
        $this->delete();
    }

    private function berkas(): string
    {
        return self::FOLDER . "/{$this->id}.bin";
    }
}
