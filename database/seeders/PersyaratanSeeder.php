<?php

namespace Database\Seeders;

use App\Support\Setelan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Daftar persyaratan awal. Yang sudah ada di database (mis. hasil ubahan admin) tidak ditimpa. */
class PersyaratanSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('pengaturan')->where('kunci', 'persyaratan')->exists()) {
            $this->command?->warn('Persyaratan sudah ada di database, tidak diubah.');
            return;
        }
        Setelan::simpan(['persyaratan' => json_encode(self::DAFTAR, JSON_UNESCAPED_UNICODE)]);
        $this->command?->info(count(self::DAFTAR) . ' persyaratan dimasukkan ke database.');
    }

    private const DAFTAR = [
        ['nama' => 'SC Nikah', 'berkas' => [
            'Surat pengantar dari Satuan / Satker',
            'Fotokopi SKCK dari kepolisian (calon istri, ayah/ibu mertua atau wali), 1 lembar',
            'Fotokopi akta cerai bagi yang duda / janda, 1 lembar',
            'Fotokopi surat kematian bagi orang tua yang meninggal, 1 lembar',
            'Fotokopi ijazah terakhir, 1 lembar',
            'Fotokopi akta kelahiran, 1 lembar',
            'Fotokopi KK dan KTP calon serta orang tua / wali nikah, 1 lembar',
            'Fotokopi surat keterangan izin orang tua, 1 lembar',
            'Fotokopi surat keterangan belum pernah nikah, 1 lembar',
            'Fotokopi surat kesanggupan calon istri / calon suami, 1 lembar',
            'Pasfoto 4x6 calon istri / calon suami background biru, 6 lembar',
        ]],
        ['nama' => 'Wali Nikah', 'berkas' => [
            'Surat pengantar dari Satuan / Satker',
            'Fotokopi KK',
            'Fotokopi surat nikah',
            'Fotokopi akta kelahiran anak yang akan menikah',
            'Pasfoto 4x6 background biru, 6 lembar',
        ]],
        ['nama' => 'Dik / Satgas', 'berkas' => [
            'Surat pengantar dari Satuan / Satker',
            'SP Dik / Satgas',
            'Pasfoto 4x6 background biru, 6 lembar',
        ]],
        ['nama' => 'DBAL / Kependudukan', 'berkas' => [
            'Surat pengantar dari Satuan / Satker, 1 lembar',
            'Fotokopi SIP, 1 lembar',
            'Fotokopi surat nikah, 1 lembar',
            'Fotokopi KK dinas, 1 lembar',
            'Fotokopi surat pindah, 1 lembar',
            'Fotokopi akta istri / anak, 1 lembar',
            'Pasfoto 4x6 background biru, 6 lembar',
        ]],
    ];
}
