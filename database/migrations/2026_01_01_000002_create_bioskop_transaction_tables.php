<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_tayang', function (Blueprint $table) {
            $table->integer('id_jadwal', true);
            $table->integer('id_movie');
            $table->string('studio', 50);
            $table->dateTime('jam_tayang');
            $table->integer('harga_tiket');
            $table->integer('stok_kursi');

            $table->unique(['studio', 'jam_tayang'], 'uq_jadwal_studio_jam');
            $table->foreign('id_movie', 'fk_jadwal_movie')
                ->references('id_movie')
                ->on('movie')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        Schema::create('pesanan', function (Blueprint $table) {
            $table->integer('id_pesanan', true);
            $table->integer('id_pelanggan');
            $table->dateTime('tanggal_pesan');
            $table->string('metode_bayar', 30);
            $table->string('status_bayar', 30);

            $table->index('tanggal_pesan', 'idx_pesanan_tanggal');
            $table->foreign('id_pelanggan', 'fk_pesanan_pelanggan')
                ->references('id_pelanggan')
                ->on('pelanggan')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        Schema::create('tiket', function (Blueprint $table) {
            $table->integer('id_tiket', true);
            $table->integer('id_jadwal');
            $table->integer('id_pesanan');
            $table->string('kursi', 10);

            $table->unique(['id_jadwal', 'kursi'], 'uq_tiket_jadwal_kursi');
            $table->foreign('id_jadwal', 'fk_tiket_jadwal')
                ->references('id_jadwal')
                ->on('jadwal_tayang')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreign('id_pesanan', 'fk_tiket_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('detail_pesanan_makanan', function (Blueprint $table) {
            $table->integer('id_detail', true);
            $table->integer('id_pesanan');
            $table->integer('id_makanan');
            $table->integer('jumlah');

            $table->foreign('id_pesanan', 'fk_detail_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('id_makanan', 'fk_detail_makanan')
                ->references('id_makanan')
                ->on('makanan_minuman')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan_makanan');
        Schema::dropIfExists('tiket');
        Schema::dropIfExists('pesanan');
        Schema::dropIfExists('jadwal_tayang');
    }
};
