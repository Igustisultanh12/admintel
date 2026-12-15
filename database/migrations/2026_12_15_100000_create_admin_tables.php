<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100);
            $t->string('username', 50)->unique();
            $t->string('sandi');
            $t->boolean('harus_ganti_sandi')->default(true);
            $t->text('totp_rahasia')->nullable(); // terenkripsi
            $t->unsignedBigInteger('totp_langkah')->nullable(); // kode terakhir yang dipakai tidak bisa dipakai lagi
            $t->timestamp('masuk_terakhir')->nullable();
            $t->timestamps();
        });
        Schema::create('pengaturan', function (Blueprint $t) {
            $t->string('kunci', 40)->primary();
            $t->text('nilai')->nullable(); // terenkripsi
        });
        Schema::create('log_api', function (Blueprint $t) {
            $t->id();
            $t->timestamp('waktu')->index();
            $t->string('jam', 13)->index(); // "2026-12-15 13", untuk grafik per jam
            $t->string('metode', 6);
            $t->string('jalur', 80); // tanpa id maupun nomor pemohon
            $t->unsignedSmallInteger('status')->nullable();
            $t->string('hasil', 40);
            $t->boolean('gangguan')->default(false)->index();
            $t->unsignedInteger('durasi_ms');
        });
        Schema::create('log_admin', function (Blueprint $t) {
            $t->id();
            $t->timestamp('waktu')->index();
            $t->string('admin', 50)->nullable();
            $t->string('aksi', 40);
            $t->string('hasil', 40);
            $t->string('rincian', 150)->nullable();
            $t->string('ip_hmac', 64)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['log_admin', 'log_api', 'pengaturan', 'admin'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
