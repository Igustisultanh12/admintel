<?php

namespace Tests\Feature;

use App\Models\AntreanFoto;
use App\Support\Jejak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdmintelTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://sinden.test/api/v1/pemohon';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['admintel.sinden_url' => 'https://sinden.test/api/v1', 'admintel.sinden_kunci' => 'snd_kunci_rahasia']);
    }

    private function sinden(array $jawaban): void
    {
        Http::fake(collect($jawaban)->mapWithKeys(fn ($j, $u) => [self::API . $u => $j])->all());
    }

    private function data(mixed $d, int $status = 200)
    {
        return Http::response(['status' => 'success', 'data' => $d], $status);
    }

    private function galat(string $kode, int $status, array $lain = [])
    {
        return Http::response(['status' => 'error', 'code' => $kode, 'message' => 'x'] + $lain, $status);
    }

    private function sudahMasuk(array $lain = []): static
    {
        return $this->withSession(['akses' => 'pmh_token', 'dari_qr' => false, 'sidik' => Jejak::sidikNomor('22608')] + $lain);
    }

    private function dialog(string $judul): \Closure
    {
        return fn ($d) => $d['judul'] === $judul;
    }

    private function permintaan(array $over = []): array
    {
        return $over + ['id' => 5, 'nama' => 'Budi Uji', 'status' => 'menunggu_foto', 'label' => ['Foto Utama Personel'], 'izin' => 'izin-rahasia'];
    }

    // ---------------------------------------------------------------- masuk

    public function test_login_success_keeps_secrets_out_of_page_and_log(): void
    {
        $this->sinden(['/masuk' => $this->data(['token' => 'pmh_token']), '/ringkasan' => $this->data(['nama' => 'Budi Uji', 'dari_qr' => false, 'sc' => null, 'skhpp' => null, 'foto' => null])]);

        $this->post('/masuk', ['nomor' => '22608/P', 'tanggal_lahir' => '1990-05-17'])->assertRedirect('/beranda');
        $isi = $this->get('/beranda')->assertOk()->getContent();
        foreach (['pmh_token', 'snd_kunci', '22608'] as $x) {
            $this->assertStringNotContainsString($x, $isi);
        }
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/masuk') && $r['nomor'] === '22608/P' && $r->hasHeader('X-Pemohon-Ip', '127.0.0.1')
            && $r->hasHeader('Authorization', 'Bearer snd_kunci_rahasia'));

        $log = json_encode(DB::table('log_akses')->get());
        $this->assertStringNotContainsString('22608', $log);
        $this->assertStringNotContainsString('127.0.0.1', $log);
        $this->assertDatabaseHas('log_akses', ['aksi' => 'masuk', 'hasil' => 'ok', 'nomor_hmac' => Jejak::sidikNomor('22608')]);
    }

    public function test_unknown_applicant_sees_not_entered_message(): void
    {
        $this->sinden(['/masuk' => $this->galat('belum_terinput', 404)]);
        $this->from('/')->post('/masuk', ['nomor' => '99999', 'tanggal_lahir' => '1990-05-17'])->assertRedirect('/')
            ->assertSessionHas('dialog', $this->dialog('Mohon maaf data anda belum terinput'))->assertSessionMissing('akses');
    }

    public function test_lock_and_outage_have_their_own_messages(): void
    {
        $this->sinden(['/masuk' => Http::sequence()->push(['code' => 'terkunci', 'tunggu' => 600], 429)->push(['code' => 'invalid_key'], 401)->push('rusak', 502)]);
        $coba = fn () => $this->from('/')->post('/masuk', ['nomor' => '22608', 'tanggal_lahir' => '1990-05-17'])->assertRedirect('/');
        $coba()->assertSessionHas('dialog', fn ($d) => str_contains($d['teks'], 'dalam 10 menit'));
        $coba()->assertSessionHas('dialog', $this->dialog('Layanan sedang gangguan'));
        $coba()->assertSessionHas('dialog', $this->dialog('Layanan sedang gangguan'));
    }

    public function test_connection_failure_on_page_load_does_not_loop(): void
    {
        Http::fake(fn () => throw new ConnectionException('mati'));
        $this->sudahMasuk()->get('/beranda')->assertStatus(503)->assertInertia(fn (Assert $p) => $p->component('Galat')->where('kode', 503));
    }

    public function test_auto_refresh_is_quiet_during_outage_and_not_logged(): void
    {
        $mati = false;
        Http::fake(function () use (&$mati) {
            return $mati ? throw new ConnectionException('mati') : $this->data(['tahapan' => [], 'pengajuan' => [['id' => 1]]]);
        });
        $this->sudahMasuk()->get('/tracking-sc', ['X-Pantau' => '1'])->assertOk();
        $this->assertDatabaseCount('log_akses', 0);
        $this->assertDatabaseCount('log_api', 0);
        $mati = true;
        $r = $this->get('/tracking-sc', ['X-Pantau' => '1'])->assertStatus(503);
        $this->assertSame('', $r->getContent());
        $this->assertDatabaseCount('log_api', 1); // gangguannya tetap tercatat
        $this->get('/tracking-sc')->assertStatus(503)->assertInertia(fn (Assert $p) => $p->component('Galat'));
        // Penanda yang dipalsukan tidak menyembunyikan percobaan masuk.
        $this->post('/masuk', ['nomor' => '22608', 'tanggal_lahir' => '1990-05-17'], ['X-Pantau' => '1']);
        $this->assertDatabaseHas('log_akses', ['aksi' => 'masuk', 'hasil' => 'gangguan']);
    }

    public function test_login_is_rate_limited_per_ip(): void
    {
        $this->sinden(['/masuk' => $this->galat('belum_terinput', 404)]);
        for ($i = 0; $i < 30; $i++) {
            $this->post('/masuk', ['nomor' => "5000{$i}", 'tanggal_lahir' => '1990-05-17']);
        }
        $this->from('/')->post('/masuk', ['nomor' => '22608', 'tanggal_lahir' => '1990-05-17'])->assertSessionHas('dialog', $this->dialog('Terlalu banyak percobaan'));
        Http::assertSentCount(30);
    }

    // ---------------------------------------------------------------- sesi

    public function test_pages_need_login_and_expired_access_ends_session(): void
    {
        foreach (['/beranda', '/tracking-sc', '/review-skhpp', '/upload-foto'] as $u) {
            $this->get($u)->assertRedirect('/')->assertSessionHas('dialog', $this->dialog('Sesi berakhir'));
        }
        $this->sinden(['/skhpp' => $this->galat('akses_berakhir', 401)]);
        $this->sudahMasuk()->get('/review-skhpp')->assertRedirect('/')->assertSessionMissing('akses');
    }

    public function test_session_is_encrypted_without_ip_or_agent(): void
    {
        config(['session.driver' => 'admintel', 'session.encrypt' => true]);
        $this->sinden(['/masuk' => $this->data(['token' => 'pmh_token'])]);
        $this->post('/masuk', ['nomor' => '22608', 'tanggal_lahir' => '1990-05-17'])->assertRedirect('/beranda');
        $baris = DB::table('sessions')->get();
        $this->assertNotEmpty($baris);
        foreach ($baris as $b) {
            $this->assertSame(['id', 'payload', 'last_activity'], array_keys((array) $b));
            $this->assertStringNotContainsString('pmh_token', base64_decode($b->payload));
        }
        $this->assertSame('AES-256-GCM', config('app.cipher'));
    }

    public function test_qr_session_only_opens_photo_upload(): void
    {
        $this->sinden(['/qr' => $this->data(['token' => 'pmh_qr'])]);
        $this->post('/qr', ['token' => 'abc'])->assertRedirect('/upload-foto');
        foreach (['/beranda', '/tracking-sc', '/review-skhpp'] as $u) {
            $this->get($u)->assertRedirect('/')->assertSessionHas('dialog', $this->dialog('Masuk untuk membuka layanan ini'));
        }
    }

    public function test_used_or_replaced_qr_explains_itself(): void
    {
        $this->sinden(['/qr' => Http::sequence()->push(['code' => 'sudah_terkirim'], 410)->push(['code' => 'link_tidak_berlaku'], 410)]);
        $this->post('/qr', ['token' => 'a'])->assertRedirect('/')->assertSessionHas('dialog', $this->dialog('Foto sudah diterima'));
        $this->post('/qr', ['token' => 'b'])->assertRedirect('/')->assertSessionHas('dialog', $this->dialog('Link sudah tidak berlaku'));
    }

    public function test_logout_revokes_access_even_if_sinden_is_down(): void
    {
        Http::fake(fn () => throw new ConnectionException('mati'));
        $this->sudahMasuk()->post('/keluar')->assertRedirect('/')->assertSessionMissing('akses');
    }

    // ---------------------------------------------------------------- foto

    private function bukaFoto(array $permintaan): void
    {
        $this->sinden(['/foto' => $this->data([$permintaan]), '/foto/5' => $this->data([])]);
        $this->sudahMasuk()->get('/upload-foto')->assertOk();
    }

    public function test_no_photo_request_shows_not_entered(): void
    {
        $this->sinden(['/foto' => $this->data([])]);
        $this->sudahMasuk()->get('/upload-foto')->assertRedirect('/beranda')->assertSessionHas('dialog', $this->dialog('Mohon maaf data anda belum terinput'));
    }

    public function test_photo_uploaded_by_officer_is_named(): void
    {
        $this->sinden([
            '/foto' => Http::sequence()->push(['data' => [$this->permintaan(['id' => null, 'status' => 'foto_diterima', 'oleh' => 'petugas', 'label' => [], 'izin' => null])]])
                ->push(['data' => [$this->permintaan(['status' => 'foto_diterima', 'izin' => null])]]),
            '/qr' => $this->galat('sudah_terkirim', 410, ['oleh' => 'petugas']),
        ]);
        $this->sudahMasuk()->get('/upload-foto')->assertOk()->assertInertia(fn (Assert $p) => $p->where('permintaan.0.status', 'petugas'));
        $this->get('/upload-foto')->assertInertia(fn (Assert $p) => $p->where('permintaan.0.status', 'terkirim')); // SINDEN versi lama
        $this->post('/qr', ['token' => 'a'])->assertSessionHas('dialog', $this->dialog('Foto sudah diunggah Petugas'));
    }

    public function test_photo_is_reencoded_sent_and_removed(): void
    {
        $this->bukaFoto($this->permintaan());
        $this->assertStringNotContainsString('izin-rahasia', $this->get('/upload-foto')->getContent());

        // Sisipan di akhir berkas & EXIF tidak boleh sampai ke SINDEN.
        $asli = UploadedFile::fake()->image('foto.jpg', 900, 1200);
        file_put_contents($asli->getRealPath(), 'RAHASIA-GPS', FILE_APPEND);
        $this->post('/upload-foto/5', ['foto_1' => $asli])->assertRedirect('/upload-foto')->assertSessionHas('dialog', $this->dialog('Foto terkirim'));

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/foto/5') && $r->hasHeader('X-Pemohon-Izin', 'izin-rahasia')
            && !str_contains($r->body(), 'RAHASIA-GPS') && str_contains($r->body(), 'name="foto_1"'));
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseHas('antrean_foto', ['permintaan_id' => 5, 'status' => 'terkirim', 'izin' => null]);
    }

    public function test_suspicious_photo_is_rejected_logged_and_blocked_when_repeated(): void
    {
        $this->bukaFoto($this->permintaan());
        $foto = function (string $sisipan, string $nama = 'foto.jpg') {
            $f = UploadedFile::fake()->image($nama, 400, 500);
            file_put_contents($f->getRealPath(), $sisipan, FILE_APPEND);
            return $f;
        };
        $this->post('/upload-foto/5', ['foto_1' => $foto('<?php echo "uji"; ?>')])->assertSessionHas('dialog', $this->dialog('Foto ditolak'));
        // PHP polos berganti nama, bukan foto sama sekali
        $this->post('/upload-foto/5', ['foto_1' => UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')])->assertSessionHas('dialog', $this->dialog('Foto ditolak'));
        $this->post('/upload-foto/5', ['foto_1' => $foto('<script>alert(1)</script>')])->assertSessionHas('dialog', $this->dialog('Upload foto diblokir sementara'));
        $this->post('/upload-foto/5', ['foto_1' => $foto('')])->assertSessionHas('dialog', $this->dialog('Upload foto diblokir sementara'));

        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/foto/5'));
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('antrean_foto', 0);
        $this->assertSame(['kode_php', 'kode_php', 'skrip_web'], DB::table('log_akses')->where('aksi', 'foto_mencurigakan')->pluck('hasil')->all());

        $this->travel(61)->minutes();
        $this->post('/upload-foto/5', ['foto_1' => $foto('')])->assertSessionHas('dialog', $this->dialog('Foto terkirim'));
    }

    public function test_scanner_finds_disguised_files_but_accepts_normal_photo_data(): void
    {
        $periksa = fn (string $isi, string $nama = 'foto.jpg') => \App\Support\PemindaiFoto::temuan(UploadedFile::fake()->createWithContent($nama, $isi));
        $this->assertSame('arsip', $periksa("\xff\xd8\xff" . "PK\x03\x04\x14\x00\x00\x00\x08\x00"));
        $this->assertSame('program', $periksa("\xff\xd8\xffMZ..This program cannot be run in DOS mode."));
        $this->assertSame('dokumen', $periksa("\xff\xd8\xff%PDF-1.7"));
        $this->assertSame('kode_php', $periksa('GIF89a<?PHP'));
        $this->assertSame('nama_berkas', $periksa('x', 'foto.php.jpg'));
        // Metadata kamera dan video "motion photo" itu wajar.
        $this->assertNull($periksa("\xff\xd8\xff<?xpacket begin='' id='W5M0'?><x:xmpmeta><rdf:RDF></rdf:RDF></x:xmpmeta>\xff\xd9\0\0\0\x18ftypmp42", 'IMG_2026.12.15.jpg'));
        // Foto biasa berisi data acak: 24 MB tidak boleh salah tangkap.
        mt_srand(7);
        for ($i = 0; $i < 6; $i++) {
            $this->assertNull($periksa(implode('', array_map(fn () => pack('V', mt_rand()) , range(1, 1_000_000)))));
        }
    }

    public function test_photo_waits_encrypted_during_outage_then_is_sent(): void
    {
        $mati = true;
        Http::fake(function ($r) use (&$mati) {
            if (str_ends_with($r->url(), '/foto')) {
                return $this->data([$this->permintaan()]);
            }
            return $mati ? throw new ConnectionException('mati') : $this->data([]);
        });
        $this->sudahMasuk()->get('/upload-foto');
        $this->post('/upload-foto/5', ['foto_1' => UploadedFile::fake()->image('f.jpg', 400, 500)])->assertSessionHas('dialog', $this->dialog('Foto sedang dikirim'));

        [$berkas] = Storage::disk('local')->allFiles();
        $isi = Storage::disk('local')->get($berkas);
        $this->assertStringNotContainsString('JFIF', $isi . base64_decode($isi));
        $this->assertStringNotContainsString('izin-rahasia', json_encode(DB::table('antrean_foto')->get()));
        $this->get('/upload-foto')->assertInertia(fn (Assert $p) => $p->where('permintaan.0.status', 'menunggu'));

        $this->artisan('admintel:kirim-foto');
        $this->assertSame(1, AntreanFoto::where('status', 'menunggu')->count()); // belum waktunya mencoba lagi
        $mati = false;
        $this->travel(2)->minutes();
        $this->artisan('admintel:kirim-foto');
        $this->assertDatabaseHas('antrean_foto', ['status' => 'terkirim']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_photo_is_deleted_after_a_day_or_when_refused(): void
    {
        Http::fake(fn () => throw new ConnectionException('mati'));
        AntreanFoto::taruh(5, 'izin', ['isi']);
        $this->travel(25)->hours();
        $this->artisan('admintel:bersihkan');
        $this->assertDatabaseHas('antrean_foto', ['status' => 'gagal']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_refused_photo_asks_for_new_link(): void
    {
        $this->sinden(['/foto' => $this->data([$this->permintaan()]), '/foto/5' => $this->galat('izin_tidak_berlaku', 410)]);
        $this->sudahMasuk()->get('/upload-foto');
        $this->post('/upload-foto/5', ['foto_1' => UploadedFile::fake()->image('f.jpg', 400, 500)])->assertSessionHas('dialog', $this->dialog('Link sudah tidak berlaku'));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_bad_files_are_rejected_and_wedding_needs_two(): void
    {
        $this->bukaFoto($this->permintaan(['label' => ['Foto Calon Suami', 'Foto Calon Istri']]));
        $baik = fn () => UploadedFile::fake()->image('f.jpg', 400, 500);
        $this->post('/upload-foto/5', ['foto_1' => $baik()])->assertSessionHasErrors('foto_2');
        $this->post('/upload-foto/5', ['foto_1' => $baik(), 'foto_2' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertSessionHasErrors('foto_2');
        $this->post('/upload-foto/5', ['foto_1' => UploadedFile::fake()->image('k.jpg', 100, 100), 'foto_2' => $baik()])->assertSessionHasErrors('foto_1');
        $this->post('/upload-foto/99', ['foto_1' => $baik()])->assertSessionHas('dialog', $this->dialog('Link sudah tidak berlaku'));
        $this->post('/upload-foto/5', ['foto_1' => $baik(), 'foto_2' => $baik()])->assertSessionHas('dialog', $this->dialog('Foto terkirim'));
    }

    public function test_sideways_phone_photo_is_turned_upright(): void
    {
        $g = imagecreatetruecolor(800, 600);
        imagefilledrectangle($g, 0, 0, 399, 599, imagecolorallocate($g, 255, 0, 0)); // sisi kiri merah
        ob_start();
        imagejpeg($g);
        $jpg = ob_get_clean();
        // EXIF Orientation = 6: harus diputar 90 derajat searah jarum jam, jadi merah pindah ke atas.
        $exif = "Exif\0\0MM\0\x2a\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        $jpg = "\xff\xd8\xff\xe1" . pack('n', strlen($exif) + 2) . $exif . substr($jpg, 2);

        $hasil = imagecreatefromstring(\App\Support\OlahFoto::bersihkan(UploadedFile::fake()->createWithContent('f.jpg', $jpg), 'foto_1'));
        $this->assertSame([600, 800], [imagesx($hasil), imagesy($hasil)]);
        $this->assertGreaterThan(200, imagecolorat($hasil, 300, 100) >> 16 & 255);
        $this->assertLessThan(60, imagecolorat($hasil, 300, 700) >> 16 & 255);
    }

    // ---------------------------------------------------------------- SC & review

    public function test_sc_page_and_preview(): void
    {
        $this->sinden(['/sc' => $this->data(['tahapan' => [], 'pengajuan' => [['id' => 1]]]), '/sc/1/pratinjau' => Http::response('%PDF-1.4', 200, ['Content-Type' => 'application/pdf'])]);
        $this->sudahMasuk()->get('/tracking-sc')->assertOk()->assertInertia(fn (Assert $p) => $p->component('TrackingSc'));
        $this->get('/tracking-sc/1/pratinjau')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_review_confirm_correction_and_stale_data(): void
    {
        $this->sinden(['/skhpp/3/tinjauan' => Http::sequence()->push(['status' => 'success'])->push(['status' => 'success'])->push(['code' => 'data_berubah'], 409)]);
        $v = str_repeat('a', 64);
        $this->sudahMasuk()->post('/review-skhpp/3', ['versi' => $v, 'hasil' => 'benar', 'koreksi' => []])->assertSessionHas('dialog', $this->dialog('Data dinyatakan benar'));
        $this->post('/review-skhpp/3', ['versi' => $v, 'hasil' => 'koreksi', 'koreksi' => [['kunci' => 'alamat', 'isi' => 'Jl. Benar 9']]])->assertSessionHas('dialog', $this->dialog('Koreksi terkirim'));
        $this->post('/review-skhpp/3', ['versi' => $v, 'hasil' => 'koreksi', 'koreksi' => []])->assertSessionHasErrors('koreksi');
        $this->from('/review-skhpp')->post('/review-skhpp/3', ['versi' => $v, 'hasil' => 'benar'])->assertRedirect('/review-skhpp')
            ->assertSessionHas('dialog', $this->dialog('Data baru saja diperbarui petugas'));
        $this->assertStringNotContainsString('Jl. Benar 9', json_encode(DB::table('log_akses')->get()));
    }

    // ---------------------------------------------------------------- umum

    // ---------------------------------------------------------------- live chat

    private function isiChat(array $over = []): array
    {
        return $over + ['token' => null, 'chat' => ['nama' => 'Tamu Uji', 'status' => 'terbuka', 'pesan' => [['id' => 1, 'dari' => 'pemohon', 'isi' => 'Halo', 'waktu' => now()->toIso8601String()]]]];
    }

    public function test_guest_chat_keeps_token_in_encrypted_cookie_only(): void
    {
        $this->get('/chat')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Chat')->where('chat', null)->where('tamu', true));
        $this->post('/chat', ['isi' => 'Halo'])->assertSessionHasErrors('nama');
        $this->post('/chat', ['isi' => 'Halo', 'nama' => 'Tamu', 'no_wa' => 'abc'])->assertSessionHasErrors('no_wa');
        Http::assertNothingSent();

        $this->sinden(['/chat' => Http::sequence()->push(['data' => $this->isiChat(['token' => 'cht_rahasia'])])->push(['data' => $this->isiChat()])->push(['data' => $this->isiChat()])]);
        $r = $this->post('/chat', ['isi' => 'Halo', 'nama' => 'Tamu'])->assertRedirect('/chat')->assertCookie('chat_tamu', 'cht_rahasia');
        $this->assertTrue($r->getCookie('chat_tamu')->isHttpOnly());
        $this->assertStringNotContainsString('cht_rahasia', (string) $r->headers);

        $isi = $this->withCookie('chat_tamu', 'cht_rahasia')->get('/chat')->assertOk()->assertInertia(fn (Assert $p) => $p->has('chat.pesan', 1))->getContent();
        $this->assertStringNotContainsString('cht_rahasia', $isi);
        $this->withCookie('chat_tamu', 'cht_rahasia')->post('/chat', ['isi' => 'Lagi'])->assertSessionHasNoErrors();
        Http::assertSent(fn ($q) => $q->method() === 'POST' && ($q->data()['isi'] ?? '') === 'Lagi' && $q->hasHeader('X-Pemohon-Chat', 'cht_rahasia'));
        $this->post('/chat/tinggalkan')->assertRedirect('/')->assertCookieExpired('chat_tamu');
    }

    public function test_logged_in_chat_uses_access_and_ignores_guest_chat_on_same_phone(): void
    {
        $this->sinden(['/chat' => $this->data($this->isiChat())]);
        $this->sudahMasuk()->withCookie('chat_tamu', 'cht_orang_lain')->get('/chat')->assertOk()->assertInertia(fn (Assert $p) => $p->where('tamu', false));
        Http::assertSent(fn ($q) => $q->hasHeader('X-Pemohon-Akses', 'pmh_token') && !$q->hasHeader('X-Pemohon-Chat'));
    }

    public function test_expired_chat_starts_over_and_new_chats_are_limited(): void
    {
        $this->sinden(['/chat' => $this->galat('chat_berakhir', 410)]);
        $this->withCookie('chat_tamu', 'cht_lama')->post('/chat', ['isi' => 'Halo'])->assertRedirect('/chat')->assertCookieExpired('chat_tamu')->assertSessionHas('dialog', $this->dialog('Percakapan sudah berakhir'));
        for ($i = 0; $i < 10; $i++) {
            $this->post('/chat', ['isi' => 'Halo', 'nama' => 'Tamu'])->assertSessionHasNoErrors();
        }
        $this->post('/chat', ['isi' => 'Halo', 'nama' => 'Tamu'])->assertSessionHasErrors('isi');
    }

    public function test_security_headers_and_log_retention(): void
    {
        $r = $this->get('/')->assertOk();
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->get('/tidak-ada')->assertNotFound()->assertInertia(fn (Assert $p) => $p->component('Galat')->has('kontak.nama')->has('logo'));

        Jejak::catat('lama');
        $this->travel(91)->days();
        Jejak::catat('baru');
        $this->artisan('admintel:bersihkan');
        $this->assertSame(['baru'], DB::table('log_akses')->pluck('aksi')->all());
    }
}
