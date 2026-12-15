<?php

namespace Tests\Feature;

use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosAndConcurrencyTest extends TestCase
{
    use DatabaseTransactions;

    private function asKasir(): static
    {
        return $this->withSession([
            'pos_auth_role' => 'kasir',
            'pos_auth_name' => 'Kasir Utama (Admin)',
            'pos_auth_email' => 'kasir@cineops.id',
            'pos_auth_pelanggan_id' => null,
        ]);
    }

    private function asPembeli(Pelanggan $p): static
    {
        return $this->withSession([
            'pos_auth_role' => 'pembeli',
            'pos_auth_name' => $p->nama,
            'pos_auth_email' => $p->email,
            'pos_auth_pelanggan_id' => $p->id_pelanggan,
        ]);
    }

    public function test_managerial_crud_creates_updates_and_deletes_movie(): void
    {
        $this->asKasir()
            ->post(route('admin.crud.movie.store'), [
                'judul' => 'Film Uji 7-Tabel',
                'genre' => 'Drama',
            ])
            ->assertRedirect(route('admin.dashboard', ['context' => 'crud']));

        $movie = Movie::where('judul', 'Film Uji 7-Tabel')->firstOrFail();

        $this->asKasir()
            ->put(route('admin.crud.movie.update', $movie->id_movie), [
                'judul' => 'Film Uji Edited',
                'genre' => 'Thriller',
            ])
            ->assertRedirect(route('admin.dashboard', ['context' => 'crud']));

        $this->assertDatabaseHas('movie', ['id_movie' => $movie->id_movie, 'judul' => 'Film Uji Edited']);

        $this->asKasir()
            ->delete(route('admin.crud.movie.destroy', $movie->id_movie))
            ->assertRedirect(route('admin.dashboard', ['context' => 'crud']));

        $this->assertDatabaseMissing('movie', ['id_movie' => $movie->id_movie]);
    }

    public function test_transactional_crud_redirect_routes_to_pos_context(): void
    {
        $this->asKasir()
            ->get(route('admin.crud.transactional-redirect'))
            ->assertRedirect(route('admin.dashboard', ['context' => 'pos']))
            ->assertSessionHas('warning');
    }

    public function test_showtime_overlap_in_same_studio_is_rejected(): void
    {
        $existing = JadwalTayang::firstOrFail();

        $this->asKasir()
            ->post(route('admin.crud.jadwal.store'), [
                'id_movie' => $existing->id_movie,
                'studio' => $existing->studio,
                'jam_tayang' => $existing->jam_tayang->copy()->addMinutes(30)->format('Y-m-d H:i:s'),
                'harga_tiket' => 50000,
                'stok_kursi' => 48,
            ])
            ->assertSessionHasErrors('jam_tayang');
    }

    public function test_cache_seat_lock_prevents_other_user_and_releases_cleanly(): void
    {
        Cache::flush();
        $budi = Pelanggan::where('email', 'budi@example.com')->firstOrFail();
        $jadwal = JadwalTayang::firstOrFail();

        $this->asPembeli($budi)
            ->postJson(route('api.seats.lock', ['jadwal' => $jadwal->id_jadwal, 'seatCode' => 'A1']))
            ->assertOk();

        $this->asKasir()
            ->postJson(route('api.seats.lock', ['jadwal' => $jadwal->id_jadwal, 'seatCode' => 'A1']))
            ->assertStatus(422);

        $this->asPembeli($budi)
            ->deleteJson(route('api.seats.release', ['jadwal' => $jadwal->id_jadwal, 'seatCode' => 'A1']))
            ->assertOk();

        $this->asKasir()
            ->postJson(route('api.seats.lock', ['jadwal' => $jadwal->id_jadwal, 'seatCode' => 'A1']))
            ->assertOk();
    }

    public function test_checkout_and_cancel_restores_seat_and_fnb_stock_via_triggers(): void
    {
        Cache::flush();
        $jadwal = JadwalTayang::firstOrFail();
        $fnb = MakananMinuman::where('stok', '>=', 5)->firstOrFail();

        $initialSeatStock = $jadwal->stok_kursi;
        $initialFnbStock = $fnb->stok;

        $this->asKasir()
            ->post(route('admin.pos.checkout'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'id_pelanggan' => 1,
                'seat_codes' => ['B1'],
                'fnb_items' => [['id_makanan' => $fnb->id_makanan, 'jumlah' => 2]],
                'metode_bayar' => 'Tunai',
                'status_bayar' => 'Lunas',
                'uang_dibayar' => 500000,
            ])
            ->assertRedirect();

        $jadwal->refresh();
        $fnb->refresh();
        $this->assertSame($initialSeatStock - 1, $jadwal->stok_kursi);
        $this->assertSame($initialFnbStock - 2, $fnb->stok);

        $latestOrder = Pesanan::orderByDesc('id_pesanan')->firstOrFail();

        // Verifikasi view v_rekap_pesanan_bioskop bebas duplikasi N x M
        $rekapRows = DB::select('SELECT * FROM v_rekap_pesanan_bioskop WHERE id_pesanan = ?', [$latestOrder->id_pesanan]);
        $this->assertCount(1, $rekapRows);

        // Cancel via sp_batalkan_pesanan memulihkan stok kursi & F&B via Trigger AFTER DELETE
        $this->asKasir()
            ->post(route('admin.pos.orders.cancel', $latestOrder->id_pesanan))
            ->assertRedirect(route('admin.dashboard', ['context' => 'pos']));

        $jadwal->refresh();
        $fnb->refresh();
        $this->assertSame($initialSeatStock, $jadwal->stok_kursi);
        $this->assertSame($initialFnbStock, $fnb->stok);
    }

    public function test_milestone_benchmark_event_and_duplicate_email_validation(): void
    {
        $this->asKasir()
            ->postJson(route('admin.milestone.benchmark'), ['iterations' => 20])
            ->assertOk()
            ->assertJsonStructure(['iterations', 'results']);

        $this->asKasir()
            ->postJson(route('admin.milestone.event'))
            ->assertOk()
            ->assertJsonStructure(['message', 'duration_ms']);

        $this->asKasir()
            ->post(route('admin.crud.pelanggan.store'), [
                'nama' => 'Duplikat Budi',
                'no_hp' => '08120000000',
                'email' => 'budi@example.com',
            ])
            ->assertSessionHasErrors('email');

        $this->get(route('login'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
