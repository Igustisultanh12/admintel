<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\JejakAdmin;
use App\Support\Merek;
use Illuminate\Http\Request;

/** Logo dan favicon: diunggah admin, ditampilkan ke semua pengunjung. */
class MerekController extends Controller
{
    public function simpan(Request $request, string $jenis)
    {
        $request->validate([$jenis => 'required|file|mimes:png,jpg,jpeg,webp|max:2048'], [
            '*.required' => 'Pilih gambar terlebih dahulu.',
            '*.mimes' => 'Gambar harus PNG, JPG, atau WebP.',
            '*.max' => 'Ukuran gambar maksimal 2 MB.',
            '*.uploaded' => 'Gambar gagal diunggah. Coba gambar yang lebih kecil.',
        ]);
        Merek::simpan($jenis, $request->file($jenis));
        JejakAdmin::catat('ubah_merek', 'ok', null, $jenis);

        return redirect('/admin/pengaturan')->with('dialog', ['ikon' => 'success', 'judul' => ucfirst($jenis) . ' diganti', 'teks' => 'Sudah tampil untuk semua pemohon.']);
    }

    public function hapus(string $jenis)
    {
        Merek::hapus($jenis);
        JejakAdmin::catat('ubah_merek', 'ok', null, "{$jenis} kembali ke bawaan");

        return redirect('/admin/pengaturan')->with('dialog', ['ikon' => 'success', 'judul' => ucfirst($jenis) . ' kembali ke bawaan', 'teks' => '']);
    }

    /** Publik: dipakai halaman masuk pemohon, sebelum ada sesi. */
    public function tampil(string $jenis)
    {
        $isi = Merek::isi($jenis);
        abort_if($isi === null, 404);

        return response($isi, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }
}
