<?php

use App\Exceptions\SindenGagal;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PanelAdmin;
use App\Http\Middleware\Pemeliharaan;
use App\Http\Middleware\SesiAdmin;
use App\Http\Middleware\SesiPemohon;
use App\Support\Merek;
use App\Support\Setelan;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(HeaderKeamanan::class);
        $middleware->web(append: [HandleInertiaRequests::class]);
        $middleware->alias(['pemohon' => SesiPemohon::class, 'pemeliharaan' => Pemeliharaan::class, 'panel' => PanelAdmin::class, 'admin' => SesiAdmin::class]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('admintel:kirim-foto')->everyMinute()->withoutOverlapping(10);
        $schedule->command('admintel:bersihkan')->hourly();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Sudah dicatat seperlunya di App\Services\Sinden, tanpa data pemohon.
        $exceptions->dontReport(SindenGagal::class);

        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $kode = $response->getStatusCode();
            if ($request->hasHeader('X-Pantau') && $kode >= 400) {
                return response('', $kode);
            }
            if ($kode === 419) {
                return redirect($request->is('admin', 'admin/*') ? '/admin/masuk' : '/')->with('dialog', ['ikon' => 'info', 'judul' => 'Sesi berakhir', 'teks' => 'Silakan masuk lagi.']);
            }
            if ($kode === 429) {
                return back()->with('dialog', ['ikon' => 'warning', 'judul' => 'Terlalu banyak percobaan', 'teks' => 'Tunggu beberapa menit, lalu coba lagi.']);
            }
            if ($kode === 413) {
                return back()->with('dialog', ['ikon' => 'error', 'judul' => 'Foto terlalu besar', 'teks' => 'Pilih foto lain dengan ukuran lebih kecil.']);
            }
            if ($request->expectsJson() && !$request->header('X-Inertia') || !in_array($kode, [403, 404, 405, 500, 503], true) || (config('app.debug') && $kode === 500)) {
                return $response;
            }
            // Alamat yang tidak ada tidak melewati HandleInertiaRequests, jadi data untuk kepala & kaki halaman dikirim di sini.
            return Inertia::render('Galat', [
                'kode' => $kode === 405 ? 404 : $kode,
                'kontak' => ['nama' => Setelan::ambil('kontak_nama'), 'wa' => Setelan::ambil('kontak_wa') ?: null],
                'logo' => Merek::url('logo'),
                'ikon' => Merek::ikon(),
            ])->toResponse($request)->setStatusCode($kode);
        });
    })->create();
