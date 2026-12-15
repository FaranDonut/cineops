<?php

namespace Database\Seeders;

use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pelanggan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $m1 = Movie::create(['judul' => 'Dune: Part Two', 'genre' => 'Sci-Fi']);
        $m2 = Movie::create(['judul' => 'Interstellar', 'genre' => 'Sci-Fi / Drama']);
        $m3 = Movie::create(['judul' => 'Jumbo', 'genre' => 'Animation']);

        $budi = Pelanggan::create(['nama' => 'Budi Santoso', 'no_hp' => '081234567890', 'email' => 'budi@example.com']);
        Pelanggan::create(['nama' => 'Siti Aminah', 'no_hp' => '081298765432', 'email' => 'siti@example.com']);
        Pelanggan::create(['nama' => 'Andi Pratama', 'no_hp' => '081345678901', 'email' => 'andi@example.com']);

        $tomorrow = now()->addDay()->startOfDay();
        $j1 = JadwalTayang::create([
            'id_movie' => $m1->id_movie,
            'studio' => 'Studio 1',
            'jam_tayang' => $tomorrow->copy()->addHours(13),
            'harga_tiket' => 55000,
            'stok_kursi' => 48,
        ]);
        JadwalTayang::create([
            'id_movie' => $m2->id_movie,
            'studio' => 'Studio 2',
            'jam_tayang' => $tomorrow->copy()->addHours(15),
            'harga_tiket' => 65000,
            'stok_kursi' => 60,
        ]);
        JadwalTayang::create([
            'id_movie' => $m3->id_movie,
            'studio' => 'Studio 1',
            'jam_tayang' => $tomorrow->copy()->addHours(17),
            'harga_tiket' => 45000,
            'stok_kursi' => 48,
        ]);

        $f1 = MakananMinuman::create(['nama' => 'Caramel Popcorn Large', 'kategori' => 'Makanan', 'harga' => 45000, 'stok' => 40]);
        $f2 = MakananMinuman::create(['nama' => 'Iced Lemon Tea', 'kategori' => 'Minuman', 'harga' => 25000, 'stok' => 60]);
        MakananMinuman::create(['nama' => 'Combo Duo', 'kategori' => 'Combo', 'harga' => 95000, 'stok' => 12]);
        MakananMinuman::create(['nama' => 'Nachos Cheese', 'kategori' => 'Snack', 'harga' => 38000, 'stok' => 15]);

        // Seed 1 pesanan sampel melalui Stored Procedure agar trigger menyesuaikan stok
        $spOrder = DB::selectOne('CALL sp_buat_pesanan(?, ?, ?)', [$budi->id_pelanggan, 'QRIS', 'Lunas']);
        $pesananId = (int) $spOrder->id_pesanan_baru;

        DB::statement('CALL sp_pesan_tiket(?, ?, ?)', [$pesananId, $j1->id_jadwal, 'C3']);
        DB::statement('CALL sp_pesan_tiket(?, ?, ?)', [$pesananId, $j1->id_jadwal, 'C4']);
        DB::statement('CALL sp_tambah_makanan(?, ?, ?)', [$pesananId, $f1->id_makanan, 1]);
        DB::statement('CALL sp_tambah_makanan(?, ?, ?)', [$pesananId, $f2->id_makanan, 2]);
    }
}
