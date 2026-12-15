<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movie', function (Blueprint $table) {
            $table->integer('id_movie', true);
            $table->string('judul', 100);
            $table->string('genre', 50);

            $table->index('judul', 'idx_movie_judul');
        });

        Schema::create('pelanggan', function (Blueprint $table) {
            $table->integer('id_pelanggan', true);
            $table->string('nama', 100);
            $table->string('no_hp', 20);
            $table->string('email', 100)->unique('uq_pelanggan_email');

            $table->index('nama', 'idx_pelanggan_nama');
        });

        Schema::create('makanan_minuman', function (Blueprint $table) {
            $table->integer('id_makanan', true);
            $table->string('nama', 100);
            $table->string('kategori', 50);
            $table->integer('harga');
            $table->integer('stok');

            $table->index('nama', 'idx_makanan_nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('makanan_minuman');
        Schema::dropIfExists('pelanggan');
        Schema::dropIfExists('movie');
    }
};
