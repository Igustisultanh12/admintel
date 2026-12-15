<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AntreanFoto;
use App\Support\Jejak;
use App\Support\Setelan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI = 'Rahasia-Admin-2026';
    private const KUNCI_LAMA = 'snd_lamalama_' . 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';
    private const KUNCI_BARU = 'snd_barubaru_' . 'BBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBB';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['admintel.sinden_url' => 'https://sinden.test/api/v1', 'admintel.sinden_kunci' => self::KUNCI_LAMA]);
    }

    private function admin(array $lain = []): Admin
    {
        return Admin::create($lain + ['nama' => 'Admin Uji', 'username' => 'admin', 'sandi' => self::SANDI, 'harus_ganti_sandi' => false, 'totp_rahasia' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP']);
    }

    private function kode(Admin $a): string
    {
        return (new Google2FA())->getCurrentOtp($a->fresh()->totp_rahasia);
    }

    private function sesi(?Admin $a = null): static
    {
        $a ??= $this->admin();
        $kini = now()->timestamp;

        return $this->withSession(['admin' => ['id' => $a->id, 'cap' => $a->capSesi(), 'mulai' => $kini, 'aktif' => $kini]]);
    }

    private function ping(array $hak = ['pemohon.access'])
    {
        return Http::response(['status' => 'success', 'client' => ['name' => 'ADMINTEL', 'scopes' => $hak, 'expires_at' => null]]);
    }

    // ---------------------------------------------------------------- masuk

    public function test_password_alone_is_not_enough(): void
    {
        $a = $this->admin();
        $this->post('/admin/masuk', ['username' => 'ADMIN', 'sandi' => self::SANDI])->assertRedirect('/admin/verifikasi');
        $this->get('/admin')->assertRedirect('/admin/masuk');
        $this->post('/admin/verifikasi', ['kode' => '000000'])->assertSessionHasErrors('kode');
        $this->post('/admin/verifikasi', ['kode' => $this->kode($a)])->assertRedirect('/admin');
        Http::fake(['*/ping' => $this->ping()]);
        $this->get('/admin')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Monitoring')->where('api.terhubung', true));
    }

    public function test_authenticator_code_cannot_be_reused(): void
    {
        $a = $this->admin();
        $kode = $this->kode($a);
        $this->post('/admin/masuk', ['username' => 'admin', 'sandi' => self::SANDI]);
        $this->post('/admin/verifikasi', ['kode' => $kode])->assertRedirect('/admin');
        $this->post('/admin/keluar');
        $this->post('/admin/masuk', ['username' => 'admin', 'sandi' => self::SANDI]);
        $this->post('/admin/verifikasi', ['kode' => $kode])->assertSessionHasErrors('kode');
    }

    public function test_first_login_installs_authenticator_then_forces_new_password(): void
    {
        $this->artisan('admintel:admin', ['username' => 'komandan'])->assertSuccessful();
        $a = Admin::firstWhere('username', 'komandan');
        $sementara = $a->reset();
        $this->post('/admin/masuk', ['username' => 'komandan', 'sandi' => $sementara])->assertRedirect('/admin/verifikasi');
        $rahasia = null;
        $this->get('/admin/verifikasi')->assertInertia(function (Assert $p) use (&$rahasia) {
            $rahasia = $p->toArray()['props']['pasang']['rahasia'];
            $p->where('pasang.qr', fn ($u) => str_starts_with($u, 'otpauth://totp/ADMINTEL'));
        });
        $this->assertNull($a->fresh()->totp_rahasia);
        $this->post('/admin/verifikasi', ['kode' => (new Google2FA())->getCurrentOtp($rahasia)])->assertRedirect('/admin');
        $this->assertStringNotContainsString($rahasia, json_encode(DB::table('admin')->get()));

        $this->get('/admin/pengaturan')->assertRedirect('/admin/sandi');
        $this->post('/admin/sandi', ['sandi_lama' => $sementara, 'sandi_baru' => 'pendek', 'sandi_baru_confirmation' => 'pendek'])->assertSessionHasErrors('sandi_baru');
        $this->post('/admin/sandi', ['sandi_lama' => $sementara, 'sandi_baru' => self::SANDI, 'sandi_baru_confirmation' => self::SANDI])->assertRedirect('/admin');
        $this->get('/admin/pengaturan')->assertOk();
    }

    public function test_wrong_passwords_are_limited_and_do_not_reveal_accounts(): void
    {
        $this->admin();
        $a = $this->post('/admin/masuk', ['username' => 'admin', 'sandi' => 'salah'])->assertSessionHasErrors('username');
        $pesan = session('errors')->first('username');
        $this->post('/admin/masuk', ['username' => 'tidak-ada', 'sandi' => 'salah']);
        $this->assertSame($pesan, session('errors')->first('username'));
        for ($i = 0; $i < 4; $i++) {
            $this->post('/admin/masuk', ['username' => 'admin', 'sandi' => 'salah']);
        }
        $this->post('/admin/masuk', ['username' => 'admin', 'sandi' => self::SANDI])->assertSessionHasErrors('username');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('username'));
    }

    public function test_correct_logins_do_not_count_as_attempts(): void
    {
        $this->admin();
        for ($i = 0; $i < 8; $i++) {
            $this->post('/admin/masuk', ['username' => 'admin', 'sandi' => self::SANDI])->assertRedirect('/admin/verifikasi');
        }
    }

    public function test_session_expires_even_while_monitoring_polls(): void
    {
        Http::fake(['*/ping' => $this->ping()]);
        $this->sesi()->get('/admin')->assertOk();
        for ($i = 0; $i < 3; $i++) {
            $this->travel(4)->minutes();
            $this->get('/admin', ['X-Pantau' => '1'])->assertOk();
        }
        $this->travel(4)->minutes();
        $this->get('/admin', ['X-Pantau' => '1'])->assertRedirect('/admin/masuk');
    }

    public function test_password_reset_kicks_out_open_sessions(): void
    {
        $a = $this->admin();
        $this->sesi($a)->get('/admin/pengaturan')->assertOk();
        $a->reset();
        $this->get('/admin/pengaturan')->assertRedirect('/admin/masuk');
    }

    public function test_every_panel_route_needs_login_and_allowed_ip(): void
    {
        foreach (['/admin', '/admin/log', '/admin/antrean', '/admin/pengaturan', '/admin/sandi'] as $u) {
            $this->get($u)->assertRedirect('/admin/masuk');
        }
        $this->withSession(['akses' => 'pmh_token'])->get('/admin')->assertRedirect('/admin/masuk'); // sesi pemohon bukan admin
        foreach (['/admin/pengaturan/api', '/admin/pengaturan/umum', '/admin/log/cari', '/admin/periksa-api', '/admin/sandi'] as $u) {
            $this->post($u)->assertRedirect('/admin/masuk');
        }
        config(['admintel.admin_ip' => ['10.1.0.0/16']]);
        $this->get('/admin/masuk')->assertNotFound();
        config(['admintel.admin_ip' => ['127.0.0.0/8']]);
        $this->get('/admin/masuk')->assertOk();
    }

    // ---------------------------------------------------------------- pengaturan API

    private function simpanApi(array $isi)
    {
        return $this->post('/admin/pengaturan/api', $isi + ['url' => 'https://sinden.test/api/v1', 'sandi' => self::SANDI]);
    }

    public function test_api_is_tested_before_saving_and_key_is_never_shown(): void
    {
        $this->sesi();
        Http::fake(fn ($r) => $r->hasHeader('Authorization', 'Bearer ' . self::KUNCI_BARU) ? $this->ping() : Http::response(['code' => 'invalid_key'], 401));

        $this->simpanApi(['kunci' => 'snd_salahnya_' . str_repeat('C', 40)])->assertSessionHasErrors('url');
        $this->assertSame(self::KUNCI_LAMA, Setelan::ambil('sinden_kunci'));
        $this->simpanApi(['kunci' => self::KUNCI_BARU, 'sandi' => 'salah'])->assertSessionHasErrors('sandi');
        $this->simpanApi(['kunci' => self::KUNCI_BARU])->assertSessionHasNoErrors();
        $this->assertSame(self::KUNCI_BARU, Setelan::ambil('sinden_kunci'));

        $db = json_encode([DB::table('pengaturan')->get(), DB::table('log_admin')->get()]);
        $this->assertStringNotContainsString('snd_barubaru', $db);
        $this->assertStringNotContainsString(self::KUNCI_BARU, $this->get('/admin/pengaturan')->assertOk()->getContent());
    }

    public function test_stored_key_is_not_sent_to_a_new_address(): void
    {
        $this->sesi();
        Http::fake();
        $this->simpanApi(['url' => 'https://penyerang.test/api/v1'])->assertSessionHasErrors('kunci');
        Http::assertNothingSent();
    }

    public function test_key_without_applicant_scope_is_refused(): void
    {
        $this->sesi();
        Http::fake(['*/ping' => $this->ping(['skhpp.read'])]);
        $this->simpanApi(['kunci' => self::KUNCI_BARU])->assertSessionHasErrors('kunci');
    }

    // ---------------------------------------------------------------- layanan, monitoring, log

    public function test_requirements_are_public_and_editable_by_admin(): void
    {
        $this->get('/persyaratan')->assertOk()->assertInertia(fn (Assert $p) => $p->has('daftar', 0));
        $this->seed();
        $this->get('/persyaratan')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Persyaratan')
            ->has('daftar', 4)->where('daftar.0.nama', 'SC Nikah')->has('daftar.0.berkas', 11)->has('daftar.1.berkas', 5)->has('daftar.2.berkas', 3)->has('daftar.3.berkas', 7));
        $baru = ['daftar' => [['nama' => 'Umrah', 'berkas' => ['Surat pengantar', 'Fotokopi KTP']]]];
        $this->post('/admin/pengaturan/persyaratan', $baru)->assertRedirect('/admin/masuk');

        $this->sesi();
        foreach ([[['nama' => '', 'berkas' => ['a']]], [['nama' => 'A', 'berkas' => []]], [['nama' => 'A', 'berkas' => [str_repeat('x', 151)]]], array_fill(0, 21, ['nama' => 'A', 'berkas' => ['a']]),
            array_fill(0, 20, ['nama' => 'A', 'berkas' => array_fill(0, 25, str_repeat('x', 150))])] as $salah) {
            $this->post('/admin/pengaturan/persyaratan', ['daftar' => $salah])->assertSessionHasErrors();
        }
        $this->post('/admin/pengaturan/persyaratan', $baru)->assertSessionHasNoErrors()->assertRedirect('/admin/pengaturan');
        $this->get('/persyaratan')->assertInertia(fn (Assert $p) => $p->where('daftar', $baru['daftar']));

        // Seeder dijalankan ulang tidak menimpa ubahan admin.
        $this->seed();
        $this->get('/persyaratan')->assertInertia(fn (Assert $p) => $p->where('daftar', $baru['daftar']));

        // Dikosongkan admin: tetap kosong, tidak kembali ke bawaan.
        $this->post('/admin/pengaturan/persyaratan', ['daftar' => []])->assertSessionHasNoErrors();
        $this->get('/persyaratan')->assertInertia(fn (Assert $p) => $p->has('daftar', 0));
    }

    public function test_maintenance_closes_applicant_pages_but_not_admin(): void
    {
        $this->sesi()->post('/admin/pengaturan/umum', ['kontak_nama' => 'Petugas A', 'kontak_wa' => '6281234567890', 'pengumuman' => 'Tutup sampai pukul 15.00', 'pemeliharaan' => true, 'jejak_hari' => 30])->assertSessionHasNoErrors();
        $this->get('/')->assertStatus(503)->assertInertia(fn (Assert $p) => $p->where('judul', 'Sedang pemeliharaan')->where('teks', 'Tutup sampai pukul 15.00')->where('kontak.wa', '6281234567890'));
        $this->post('/masuk', ['nomor' => '22608', 'tanggal_lahir' => '1990-05-17'])->assertStatus(503);
        $this->get('/admin/pengaturan')->assertOk();
        $this->post('/admin/pengaturan/umum', ['kontak_nama' => 'A', 'kontak_wa' => '0812', 'pemeliharaan' => false, 'jejak_hari' => 30])->assertSessionHasErrors('kontak_wa');
    }

    public function test_logo_and_favicon_can_be_set_and_reset(): void
    {
        $this->get('/')->assertInertia(fn (Assert $p) => $p->where('logo', null)->where('ikon', '/ikon.svg'));
        $this->get('/merek/logo')->assertNotFound();
        $this->post('/admin/pengaturan/merek/logo', ['logo' => UploadedFile::fake()->image('l.png')])->assertRedirect('/admin/masuk');

        $this->sesi();
        $asli = UploadedFile::fake()->image('logo.png', 900, 450);
        file_put_contents($asli->getRealPath(), '<script>SISIPAN</script>', FILE_APPEND);
        $this->post('/admin/pengaturan/merek/logo', ['logo' => $asli])->assertSessionHasNoErrors();
        $logo = $this->get('/')->viewData('page')['props']['logo'];
        $this->get('/')->assertSee('id="ikon" href="' . $logo . '"', false); // favicon mengikuti logo
        $r = $this->get($logo)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('immutable', $r->headers->get('Cache-Control'));
        $this->assertNull($r->headers->get('Set-Cookie'));
        $this->assertStringNotContainsString('SISIPAN', $r->getContent());
        $this->assertSame([512, 256], array_slice(getimagesizefromstring($r->getContent()), 0, 2));

        $this->post('/admin/pengaturan/merek/favicon', ['favicon' => UploadedFile::fake()->image('f.jpg', 400, 200)])->assertSessionHasNoErrors();
        $this->assertSame([192, 192], array_slice(getimagesizefromstring($this->get('/merek/favicon')->getContent()), 0, 2));
        $this->get('/')->assertInertia(fn (Assert $p) => $p->where('ikon', fn ($u) => str_starts_with($u, '/merek/favicon?v=')));

        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post('/admin/pengaturan/merek/logo', ['logo' => $svg])->assertSessionHasErrors('logo');
        $this->post('/admin/pengaturan/merek/lain', [])->assertNotFound();

        $this->delete('/admin/pengaturan/merek/logo')->assertRedirect('/admin/pengaturan');
        $this->get('/')->assertInertia(fn (Assert $p) => $p->where('logo', null));
        $this->get('/merek/logo')->assertNotFound();
    }

    public function test_api_log_has_no_ids_or_personal_data(): void
    {
        Http::fake(['*/pemohon/sc/77/pratinjau' => Http::response(['code' => 'not_found'], 404), '*/pemohon/masuk' => fn () => throw new ConnectionException('mati')]);
        $this->withSession(['akses' => 'pmh_token', 'dari_qr' => false])->get('/tracking-sc/77/pratinjau');
        $this->post('/masuk', ['nomor' => '22608', 'tanggal_lahir' => '1990-05-17']);
        $this->assertDatabaseHas('log_api', ['jalur' => '/pemohon/sc/{id}/pratinjau', 'hasil' => 'not_found', 'gangguan' => false]);
        $this->assertDatabaseHas('log_api', ['jalur' => '/pemohon/masuk', 'hasil' => 'tidak_terjangkau', 'gangguan' => true]);
        $this->assertStringNotContainsString('22608', json_encode(DB::table('log_api')->get()));
    }

    public function test_monitoring_warns_about_excess_scope_and_counts_calls(): void
    {
        Http::fake(['*/ping' => $this->ping(['pemohon.access', 'skhpp.read'])]);
        DB::table('log_api')->insert(array_map(fn ($g) => ['waktu' => now(), 'jam' => now()->format('Y-m-d H'), 'metode' => 'GET', 'jalur' => '/pemohon/sc', 'hasil' => $g ? 'x' : 'ok', 'gangguan' => $g, 'durasi_ms' => 100], [0, 0, 1]));
        $this->sesi()->get('/admin')->assertInertia(fn (Assert $p) => $p->where('api.hak_lebih', ['skhpp.read'])->has('perJam', 24)
            ->where('perJam.23.berhasil', 2)->where('perJam.23.gangguan', 1)->where('perJam.23.ms', 100)->where('server.jadwal_jalan', false));
        $this->artisan('admintel:kirim-foto');
        $this->get('/admin')->assertInertia(fn (Assert $p) => $p->where('server.jadwal_jalan', true));
    }

    public function test_log_search_keeps_number_out_of_url(): void
    {
        foreach (['22608', '77777'] as $n) {
            Jejak::catat('masuk', $n === '22608' ? 'ok' : 'belum_terinput', Jejak::sidikNomor($n));
        }
        $this->sesi();
        $tujuan = $this->post('/admin/log/cari', ['nomor' => '22608/P'])->headers->get('Location');
        $this->assertStringNotContainsString('22608', $tujuan);
        $this->get($tujuan)->assertInertia(fn (Assert $p) => $p->has('log.data', 1)->where('log.data.0.hasil', 'ok')->missing('log.data.0.ip_hmac'));
        $this->get('/admin/log/pemohon?semua=1&hasil=gagal')->assertInertia(fn (Assert $p) => $p->has('log.data', 1)->where('log.data.0.hasil', 'belum_terinput'));
        foreach (['api', 'admin'] as $j) {
            $this->get("/admin/log/{$j}")->assertOk();
        }
        $this->get('/admin/log/users')->assertNotFound();
    }

    public function test_log_shows_only_important_events_by_default(): void
    {
        foreach ([['masuk', 'ok'], ['keluar', 'ok'], ['lihat_sc', 'ok'], ['masuk', 'belum_terinput'], ['kirim_foto', 'terkirim'], ['tinjau_skhpp', 'koreksi'], ['masuk', 'terkunci']] as [$aksi, $hasil]) {
            Jejak::catat($aksi, $hasil);
        }
        $ambil = fn ($u) => collect($this->get($u)->viewData('page')['props']['log']['data'])->map(fn ($b) => ((array) $b)['aksi'] . ':' . ((array) $b)['hasil'])->all();
        $this->sesi();
        $this->assertSame(['masuk:terkunci', 'tinjau_skhpp:koreksi', 'kirim_foto:terkirim'], $ambil('/admin/log'));
        $this->assertCount(7, $ambil('/admin/log/pemohon?semua=1'));
        // Pencarian satu pemohon menampilkan jejak lengkapnya.
        $this->assertStringContainsString('semua=1', $this->post('/admin/log/cari', ['nomor' => '22608'])->headers->get('Location'));
        $this->assertSame([], $ambil('/admin/log/admin')); // "cari nomor" bukan perubahan
    }

    public function test_queue_can_be_sent_or_deleted(): void
    {
        $this->sesi();
        Http::fake(['*/pemohon/foto/5' => Http::response(['status' => 'success'])]);
        $a = AntreanFoto::taruh(5, 'izin-rahasia', ['isi']);
        $b = AntreanFoto::taruh(6, 'izin-rahasia', ['isi']);
        $this->assertStringNotContainsString('izin-rahasia', $this->get('/admin/antrean')->assertOk()->getContent());
        $this->post("/admin/antrean/{$a->id}/kirim")->assertRedirect('/admin/antrean');
        $this->assertSame('terkirim', $a->fresh()->status);
        $this->delete("/admin/antrean/{$b->id}")->assertRedirect('/admin/antrean');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(['kirim_antrean', 'hapus_antrean'], DB::table('log_admin')->pluck('aksi')->all());
    }
}
