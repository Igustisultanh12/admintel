<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tidak ada data pemohon di sini: sesi & izin terenkripsi, nomor & IP hanya HMAC. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('log_akses', function (Blueprint $t) {
            $t->id();
            $t->timestamp('waktu')->index();
            $t->string('aksi', 40);
            $t->string('hasil', 40);
            $t->string('nomor_hmac', 64)->nullable()->index();
            $t->string('ip_hmac', 64)->nullable()->index();
        });
        Schema::create('antrean_foto', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('permintaan_id')->index();
            $t->text('izin')->nullable(); // terenkripsi
            $t->string('status', 10)->index(); // menunggu | terkirim | gagal
            $t->unsignedSmallInteger('percobaan')->default(0);
            $t->timestamp('coba_lagi_at')->nullable();
            $t->timestamp('kedaluwarsa_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antrean_foto');
        Schema::dropIfExists('log_akses');
        Schema::dropIfExists('sessions');
    }
};
