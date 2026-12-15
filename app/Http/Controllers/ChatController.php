<?php

namespace App\Http\Controllers;

use App\Exceptions\SindenGagal;
use App\Services\Sinden;
use App\Support\Jejak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Live chat dengan petugas; petugas membalas dari SINDEN dan isi chat hanya tersimpan di sana.
 * Yang sudah masuk dikenali dari aksesnya. Yang belum memakai token di cookie terenkripsi, supaya balasan petugas
 * masih bisa dibaca setelah browser ditutup.
 */
class ChatController extends Controller
{
    private const COOKIE = 'chat_tamu';
    private const COOKIE_HARI = 7;
    private const BARU_PER_JAM = 10;

    public function __construct(private readonly Sinden $sinden)
    {
    }

    public function tampil(Request $request)
    {
        $akses = $this->akses($request);

        return Inertia::render('Chat', [
            'chat' => $akses || $request->cookie(self::COOKIE) ? $this->sinden->chat($akses, $request->cookie(self::COOKIE))['chat'] : null,
            'tamu' => $akses === null,
        ]);
    }

    public function kirim(Request $request)
    {
        $akses = $this->akses($request);
        $token = $request->cookie(self::COOKIE);
        $baru = !$akses && (!$token || $request->filled('nama'));
        $d = $request->validate([
            'isi' => 'required|string|max:1000',
            'nama' => [$baru ? 'required' : 'nullable', 'string', 'max:100'],
            'no_wa' => ['nullable', 'regex:/^\s*(\+?62|0)[\s-]?8(?:[\s-]?\d){7,12}\s*$/'],
        ], [
            'isi.required' => 'Tulis pesan Anda dulu.',
            'isi.max' => 'Pesan maksimal 1000 huruf.',
            'nama.*' => 'Isi nama Anda, maksimal 100 huruf.',
            'no_wa.regex' => 'Nomor WhatsApp tidak benar. Contoh: 081234567890.',
        ]);
        if ($baru && RateLimiter::hit('chat-baru:' . Jejak::sidik($request->ip()), 3600) > self::BARU_PER_JAM) {
            throw ValidationException::withMessages(['isi' => 'Terlalu banyak percakapan baru. Coba lagi satu jam lagi.']);
        }
        try {
            $hasil = $this->sinden->kirimChat($akses, $token, $d);
        } catch (SindenGagal $e) {
            Jejak::catat('kirim_chat', $e->kode);
            if ($e->kode === 'chat_berakhir') {
                return redirect('/chat')->withoutCookie(self::COOKIE)->with('dialog', $e->dialog());
            }
            throw $e;
        }
        Jejak::catat('kirim_chat');
        $balik = redirect('/chat');

        return ($hasil['token'] ?? null) ? $balik->cookie(self::COOKIE, $hasil['token'], self::COOKIE_HARI * 24 * 60) : $balik;
    }

    /** HP sering dipakai bergantian: tamu bisa menghapus percakapannya dari HP ini. */
    public function tinggalkan()
    {
        return redirect('/')->withoutCookie(self::COOKIE);
    }

    /** Sesi dari QR hanya untuk foto, jadi di sini dianggap tamu. */
    private function akses(Request $request): ?string
    {
        return $request->session()->get('dari_qr') ? null : $request->session()->get('akses');
    }
}
