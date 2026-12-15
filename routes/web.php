<?php

use App\Http\Controllers\Admin\MasukController as MasukAdmin;
use App\Http\Controllers\Admin\MerekController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\MasukController;
use App\Support\Merek;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- pemohon
Route::middleware('pemeliharaan')->group(function () {
    Route::get('/', [MasukController::class, 'form']);
    Route::get('/persyaratan', [MasukController::class, 'persyaratan']);
    Route::post('/masuk', [MasukController::class, 'masuk'])->middleware('throttle:masuk');
    Route::get('/foto', [MasukController::class, 'halamanQr']); // tujuan QR/link petugas: /foto#token
    Route::get('/chat', [ChatController::class, 'tampil']);
    Route::post('/chat', [ChatController::class, 'kirim'])->middleware('throttle:chat');
    Route::post('/chat/tinggalkan', [ChatController::class, 'tinggalkan']);
    Route::post('/qr', [MasukController::class, 'qr'])->middleware('throttle:masuk');

    Route::middleware('pemohon')->group(function () {
        Route::get('/upload-foto', [LayananController::class, 'foto']);
        Route::post('/upload-foto/{id}', [LayananController::class, 'kirimFoto'])->whereNumber('id')->middleware('throttle:kirim');
    });

    Route::middleware('pemohon:penuh')->group(function () {
        Route::get('/beranda', [MasukController::class, 'beranda']);
        Route::get('/tracking-sc', [LayananController::class, 'sc']);
        Route::get('/tracking-sc/{id}/pratinjau', [LayananController::class, 'scPratinjau'])->whereNumber('id');
        Route::get('/review-skhpp', [LayananController::class, 'skhpp']);
        Route::post('/review-skhpp/{id}', [LayananController::class, 'tinjauan'])->whereNumber('id')->middleware('throttle:kirim');
    });
});
Route::post('/keluar', [MasukController::class, 'keluar']);

// Logo & favicon dari admin. Tanpa sesi, supaya bisa disimpan di cache browser.
Route::get('/merek/{jenis}', [MerekController::class, 'tampil'])->whereIn('jenis', Merek::JENIS)->withoutMiddleware('web');

// ---------------------------------------------------------------- admin
Route::prefix('admin')->middleware('panel')->group(function () {
    Route::get('/masuk', [MasukAdmin::class, 'form']);
    Route::post('/masuk', [MasukAdmin::class, 'masuk']);
    Route::get('/verifikasi', [MasukAdmin::class, 'formVerifikasi']);
    Route::post('/verifikasi', [MasukAdmin::class, 'verifikasi']);

    Route::middleware('admin')->group(function () {
        Route::get('/', [PanelController::class, 'monitoring']);
        Route::post('/periksa-api', [PanelController::class, 'periksaApi'])->middleware('throttle:kirim');
        Route::get('/log/{jenis?}', [PanelController::class, 'log'])->whereIn('jenis', ['pemohon', 'api', 'admin']);
        Route::post('/log/cari', [PanelController::class, 'cariNomor']);
        Route::get('/antrean', [PanelController::class, 'antrean']);
        Route::post('/antrean/{antrean}/kirim', [PanelController::class, 'kirimAntrean']);
        Route::delete('/antrean/{antrean}', [PanelController::class, 'hapusAntrean']);
        Route::get('/pengaturan', [PengaturanController::class, 'tampil']);
        Route::post('/pengaturan/api', [PengaturanController::class, 'simpanApi']);
        Route::post('/pengaturan/umum', [PengaturanController::class, 'simpanUmum']);
        Route::post('/pengaturan/persyaratan', [PengaturanController::class, 'simpanPersyaratan']);
        Route::post('/pengaturan/merek/{jenis}', [MerekController::class, 'simpan'])->whereIn('jenis', Merek::JENIS);
        Route::delete('/pengaturan/merek/{jenis}', [MerekController::class, 'hapus'])->whereIn('jenis', Merek::JENIS);
        Route::get('/sandi', [MasukAdmin::class, 'formSandi']);
        Route::post('/sandi', [MasukAdmin::class, 'gantiSandi']);
        Route::post('/keluar', [MasukAdmin::class, 'keluar']);
    });
});
