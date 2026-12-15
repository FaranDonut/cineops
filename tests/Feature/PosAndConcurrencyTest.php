<?php

namespace Tests\Feature;

use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pesanan;
use App\Models\SeatLock;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PosAndConcurrencyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_managerial_crud_creates_updates_and_deletes_movie(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();

        $this->actingAs($kasir)
            ->post(route('admin.crud.movie.store'), [
                'judul' => 'Film Uji CRUD',
                'genre' => 'Drama',
                'duration_minutes' => 115,
                'age_rating' => '13+',
                'status' => 'now_showing',
            ])
            ->assertRedirect(route('admin.dashboard', ['context' => 'crud']));

        $movie = Movie::where('judul', 'Film Uji CRUD')->firstOrFail();

        $this->actingAs($kasir)
            ->put(route('admin.crud.movie.update', $movie->id_movie), [
                'judul' => 'Film Uji CRUD Edited',
                'genre' => 'Thriller',
                'duration_minutes' => 120,
                'age_rating' => '17+',
                'status' => 'coming_soon',
            ])
            ->assertRedirect(route('admin.dashboard', ['context' => 'crud']));

        $this->assertDatabaseHas('movie', ['id_movie' => $movie->id_movie, 'judul' => 'Film Uji CRUD Edited']);

        $this->actingAs($kasir)
            ->delete(route('admin.crud.movie.destroy', $movie->id_movie))
            ->assertRedirect(route('admin.dashboard', ['context' => 'crud']));

        $this->assertDatabaseMissing('movie', ['id_movie' => $movie->id_movie]);
    }

    public function test_transactional_crud_redirect_routes_to_pos_context(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();

        $this->actingAs($kasir)
            ->get(route('admin.crud.transactional-redirect'))
            ->assertRedirect(route('admin.dashboard', ['context' => 'pos']))
            ->assertSessionHas('warning');
    }

    public function test_showtime_overlap_in_same_studio_is_rejected(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();
        $existing = JadwalTayang::where('tenant_id', 1)->firstOrFail();

        $this->actingAs($kasir)
            ->post(route('admin.crud.jadwal.store'), [
                'id_movie' => $existing->id_movie,
                'studio_id' => $existing->studio_id,
                'jam_tayang' => $existing->jam_tayang->copy()->addMinutes(30)->format('Y-m-d H:i:s'),
                'harga_tiket' => 50000,
            ])
            ->assertSessionHasErrors('jam_tayang');
    }

    public function test_seat_lock_prevents_other_user_and_expires_cleanly(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();
        $pembeli = User::where('email', 'pembeli@cineops.id')->firstOrFail();
        $jadwal = JadwalTayang::where('tenant_id', 1)->firstOrFail();
        $seat = Studio::findOrFail($jadwal->studio_id)->seats()->where('seat_code', 'A1')->firstOrFail();

        // Pembeli mengunci kursi A1
        $this->actingAs($pembeli)
            ->postJson(route('api.seats.lock', ['jadwal' => $jadwal->id_jadwal, 'seatId' => $seat->id]))
            ->assertOk();

        // Kasir tidak bisa mengunci kursi A1 yang sedang dikunci Pembeli
        $this->actingAs($kasir)
            ->postJson(route('api.seats.lock', ['jadwal' => $jadwal->id_jadwal, 'seatId' => $seat->id]))
            ->assertStatus(422);

        // Simulasikan lock kadaluarsa
        SeatLock::where('id_jadwal', $jadwal->id_jadwal)
            ->where('studio_seat_id', $seat->id)
            ->update(['expires_at' => now()->subMinute()]);

        // Setelah kadaluarsa, Kasir bisa mengunci kursi A1
        $this->actingAs($kasir)
            ->postJson(route('api.seats.lock', ['jadwal' => $jadwal->id_jadwal, 'seatId' => $seat->id]))
            ->assertOk();
    }

    public function test_checkout_and_cancel_restores_seat_and_fnb_stock_via_triggers(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();
        $jadwal = JadwalTayang::where('tenant_id', 1)->firstOrFail();
        $seat = Studio::findOrFail($jadwal->studio_id)->seats()->where('seat_code', 'B1')->firstOrFail();
        $fnb = MakananMinuman::where('tenant_id', 1)->where('stok', '>=', 5)->firstOrFail();

        $initialSeatStock = $jadwal->stok_kursi;
        $initialFnbStock = $fnb->stok;

        $this->actingAs($kasir)
            ->post(route('admin.pos.checkout'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'seat_ids' => [$seat->id],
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

        // Verifikasi view v_rekap_pesanan_bioskop bebas duplikasi N x M (1 pesanan = 1 baris)
        $rekapRows = DB::select('SELECT * FROM v_rekap_pesanan_bioskop WHERE id_pesanan = ?', [$latestOrder->id_pesanan]);
        $this->assertCount(1, $rekapRows);

        // Cancel / Refund memulihkan stok kursi & F&B via Trigger AFTER DELETE
        $this->actingAs($kasir)
            ->post(route('admin.pos.orders.cancel', $latestOrder->id_pesanan))
            ->assertRedirect(route('admin.dashboard', ['context' => 'pos']));

        $jadwal->refresh();
        $fnb->refresh();
        $this->assertSame($initialSeatStock, $jadwal->stok_kursi);
        $this->assertSame($initialFnbStock, $fnb->stok);
    }

    public function test_milestone_benchmark_deadlock_and_event_endpoints_work(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();

        $this->actingAs($kasir)
            ->postJson(route('admin.milestone.benchmark'), ['iterations' => 20])
            ->assertOk()
            ->assertJsonStructure(['iterations', 'results']);

        $this->actingAs($kasir)
            ->postJson(route('admin.milestone.event'), ['action' => 'rekap'])
            ->assertOk()
            ->assertJsonStructure(['message', 'duration_ms']);
    }

    public function test_saas_tenant_onboarding_creates_isolated_workspace(): void
    {
        $this->post(route('register.tenant.submit'), [
            'tenant_name' => 'Starlight Cinema',
            'cinema_name' => 'Starlight Surabaya',
            'city' => 'Surabaya',
            'name' => 'Admin Starlight',
            'email' => 'admin@starlight-test.id',
            'phone' => '081299998888',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('admin.dashboard', ['context' => 'crud']));

        $this->assertDatabaseHas('tenants', ['name' => 'Starlight Cinema']);
        $this->assertDatabaseHas('cinemas', ['name' => 'Starlight Surabaya']);
        $this->assertDatabaseHas('users', ['email' => 'admin@starlight-test.id', 'role' => User::ROLE_KASIR]);
    }

    public function test_gate_ticket_checkin_marks_used_and_prevents_reuse(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();
        $tiket = \App\Models\Tiket::where('tenant_id', 1)->where('status', 'active')->firstOrFail();

        $this->actingAs($kasir)
            ->post(route('admin.pos.tickets.checkin'), ['ticket_code' => $tiket->ticket_code])
            ->assertRedirect(route('admin.dashboard', ['context' => 'pos']))
            ->assertSessionHas('success');

        $this->assertSame('used', $tiket->fresh()->status);

        // Check-in ulang harus ditolak dengan warning
        $this->actingAs($kasir)
            ->post(route('admin.pos.tickets.checkin'), ['ticket_code' => $tiket->ticket_code])
            ->assertRedirect(route('admin.dashboard', ['context' => 'pos']))
            ->assertSessionHas('warning');
    }

    public function test_duplicate_pelanggan_email_returns_validation_error_not_500(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();

        $this->actingAs($kasir)
            ->post(route('admin.crud.pelanggan.store'), [
                'nama' => 'Duplikat Budi',
                'no_hp' => '08120000000',
                'email' => 'pembeli@cineops.id',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_security_headers_are_present(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
