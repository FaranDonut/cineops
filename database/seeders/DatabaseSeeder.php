<?php

namespace Database\Seeders;

use App\Models\Cinema;
use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pelanggan;
use App\Models\SeatTier;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\StudioSeatBuilderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seatBuilder = app(StudioSeatBuilderService::class);

        // Tenant 1: CineOps Nusantara (Default Demo Tenant)
        $tenant1 = Tenant::create([
            'name' => 'CineOps Nusantara',
            'slug' => 'cineops-nusantara',
            'status' => 'active',
        ]);

        $cinema1 = Cinema::create([
            'tenant_id' => $tenant1->id,
            'name' => 'CineOps Grand Indonesia',
            'city' => 'Jakarta Pusat',
            'address' => 'Jl. M.H. Thamrin No. 1, Jakarta',
        ]);

        // 2 Peran RBAC: Kasir (as Admin) & Pembeli
        $kasir1 = User::create([
            'tenant_id' => $tenant1->id,
            'cinema_id' => $cinema1->id,
            'name' => 'Kasir Utama (Admin)',
            'email' => 'kasir@cineops.id',
            'password' => Hash::make('password'),
            'role' => User::ROLE_KASIR,
            'phone' => '081200001111',
        ]);

        $pembeli1 = User::create([
            'tenant_id' => $tenant1->id,
            'cinema_id' => $cinema1->id,
            'name' => 'Budi Santoso',
            'email' => 'pembeli@cineops.id',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PEMBELI,
            'phone' => '081234567890',
        ]);

        $pelanggan1 = Pelanggan::create([
            'tenant_id' => $tenant1->id,
            'user_id' => $pembeli1->id,
            'nama' => $pembeli1->name,
            'no_hp' => $pembeli1->phone,
            'email' => $pembeli1->email,
        ]);

        Pelanggan::create([
            'tenant_id' => $tenant1->id,
            'nama' => 'Siti Aminah',
            'no_hp' => '081298765432',
            'email' => 'siti@example.com',
        ]);

        Pelanggan::create([
            'tenant_id' => $tenant1->id,
            'nama' => 'Andi Pratama',
            'no_hp' => '081345678901',
            'email' => 'andi@example.com',
        ]);

        // Seat Tiers
        $tierRegular = SeatTier::create([
            'tenant_id' => $tenant1->id,
            'name' => 'Regular',
            'price_modifier' => 0,
            'color_hex' => '#1E40AF',
        ]);

        $tierVip = SeatTier::create([
            'tenant_id' => $tenant1->id,
            'name' => 'VIP Recliner',
            'price_modifier' => 25000,
            'color_hex' => '#D97706',
        ]);

        // Studios & Seat Maps
        $studio1 = Studio::create([
            'tenant_id' => $tenant1->id,
            'cinema_id' => $cinema1->id,
            'name' => 'Studio 1 (Dolby Atmos)',
            'rows_count' => 6,
            'cols_count' => 8,
        ]);
        $seatBuilder->generateGrid($studio1, 6, 8, $tierRegular->id);
        $studio1->seats()->whereIn('row_label', ['E', 'F'])->update(['seat_tier_id' => $tierVip->id]);

        $studio2 = Studio::create([
            'tenant_id' => $tenant1->id,
            'cinema_id' => $cinema1->id,
            'name' => 'Studio 2 (IMAX)',
            'rows_count' => 6,
            'cols_count' => 10,
        ]);
        $seatBuilder->generateGrid($studio2, 6, 10, $tierRegular->id);
        $studio2->seats()->where('row_label', 'F')->update(['seat_tier_id' => $tierVip->id]);

        // Movies
        $movie1 = Movie::create([
            'tenant_id' => $tenant1->id,
            'judul' => 'Dune: Part Two',
            'genre' => 'Sci-Fi / Adventure',
            'duration_minutes' => 166,
            'age_rating' => '13+',
            'synopsis' => 'Paul Atreides bersatu dengan Chani dan kaum Fremen untuk membalas dendam kepada para konspirator yang menghancurkan keluarganya.',
            'status' => 'now_showing',
        ]);

        $movie2 = Movie::create([
            'tenant_id' => $tenant1->id,
            'judul' => 'Interstellar',
            'genre' => 'Sci-Fi / Drama',
            'duration_minutes' => 169,
            'age_rating' => '13+',
            'synopsis' => 'Tim penjelajah menembus lubang cacing di ruang angkasa demi menyelamatkan kelangsungan hidup umat manusia.',
            'status' => 'now_showing',
        ]);

        $movie3 = Movie::create([
            'tenant_id' => $tenant1->id,
            'judul' => 'Jumbo',
            'genre' => 'Animation / Family',
            'duration_minutes' => 102,
            'age_rating' => 'SU',
            'synopsis' => 'Petualangan hangat tentang persahabatan, keberanian, dan mimpi besar seorang anak.',
            'status' => 'now_showing',
        ]);

        // Showtimes (non-overlapping)
        $baseDate = now()->startOfDay()->addHours(13);
        $jadwal1 = JadwalTayang::create([
            'tenant_id' => $tenant1->id,
            'cinema_id' => $cinema1->id,
            'id_movie' => $movie1->id_movie,
            'studio_id' => $studio1->id,
            'studio' => $studio1->name,
            'jam_tayang' => $baseDate->copy(),
            'ends_at' => $baseDate->copy()->addMinutes($movie1->duration_minutes),
            'harga_tiket' => 55000,
            'stok_kursi' => $studio1->seats()->count(),
            'status' => 'scheduled',
        ]);

        $jadwal2 = JadwalTayang::create([
            'tenant_id' => $tenant1->id,
            'cinema_id' => $cinema1->id,
            'id_movie' => $movie2->id_movie,
            'studio_id' => $studio2->id,
            'studio' => $studio2->name,
            'jam_tayang' => $baseDate->copy()->addHours(1),
            'ends_at' => $baseDate->copy()->addHours(1)->addMinutes($movie2->duration_minutes),
            'harga_tiket' => 65000,
            'stok_kursi' => $studio2->seats()->count(),
            'status' => 'scheduled',
        ]);

        $jadwal3 = JadwalTayang::create([
            'tenant_id' => $tenant1->id,
            'cinema_id' => $cinema1->id,
            'id_movie' => $movie3->id_movie,
            'studio_id' => $studio1->id,
            'studio' => $studio1->name,
            'jam_tayang' => $baseDate->copy()->addHours(4),
            'ends_at' => $baseDate->copy()->addHours(4)->addMinutes($movie3->duration_minutes),
            'harga_tiket' => 45000,
            'stok_kursi' => $studio1->seats()->count(),
            'status' => 'scheduled',
        ]);

        // F&B Items
        $fnb1 = MakananMinuman::create([
            'tenant_id' => $tenant1->id,
            'nama' => 'Caramel Popcorn Large',
            'kategori' => 'Makanan',
            'harga' => 45000,
            'stok' => 40,
            'min_stock_alert' => 5,
            'is_available' => true,
        ]);

        $fnb2 = MakananMinuman::create([
            'tenant_id' => $tenant1->id,
            'nama' => 'Iced Lemon Tea',
            'kategori' => 'Minuman',
            'harga' => 25000,
            'stok' => 60,
            'min_stock_alert' => 5,
            'is_available' => true,
        ]);

        $fnb3 = MakananMinuman::create([
            'tenant_id' => $tenant1->id,
            'nama' => 'Combo Duo (2 Popcorn + 2 Cola)',
            'kategori' => 'Combo',
            'harga' => 95000,
            'stok' => 12,
            'min_stock_alert' => 5,
            'is_available' => true,
        ]);

        $fnb4 = MakananMinuman::create([
            'tenant_id' => $tenant1->id,
            'nama' => 'Nachos Cheese',
            'kategori' => 'Snack',
            'harga' => 38000,
            'stok' => 4,
            'min_stock_alert' => 5,
            'is_available' => true,
        ]);

        // Sample Checkout via CheckoutService (menguji SP + Trigger + Function sejak awal)
        $checkout = app(CheckoutService::class);
        $sampleSeats = $studio1->seats()->whereIn('seat_code', ['C3', 'C4'])->pluck('id')->all();
        $checkout->checkout([
            'id_jadwal' => $jadwal1->id_jadwal,
            'id_pelanggan' => $pelanggan1->id_pelanggan,
            'seat_ids' => $sampleSeats,
            'fnb_items' => [
                ['id_makanan' => $fnb1->id_makanan, 'jumlah' => 1],
                ['id_makanan' => $fnb2->id_makanan, 'jumlah' => 2],
            ],
            'metode_bayar' => 'QRIS',
            'status_bayar' => 'Lunas',
        ], $kasir1);

        // Tenant 2: Untuk verifikasi isolasi multi-tenant
        $tenant2 = Tenant::create([
            'name' => 'Aurora Cinema Group',
            'slug' => 'aurora-cinema',
            'status' => 'active',
        ]);

        $cinema2 = Cinema::create([
            'tenant_id' => $tenant2->id,
            'name' => 'Aurora Bandung PVJ',
            'city' => 'Bandung',
            'address' => 'Jl. Sukajadi No. 131',
        ]);

        User::create([
            'tenant_id' => $tenant2->id,
            'cinema_id' => $cinema2->id,
            'name' => 'Kasir Aurora',
            'email' => 'kasir@aurora.id',
            'password' => Hash::make('password'),
            'role' => User::ROLE_KASIR,
        ]);
    }
}
