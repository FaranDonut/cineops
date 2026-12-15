<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kasir_can_access_admin_dashboard_and_cannot_access_buyer_browse(): void
    {
        $kasir = User::where('email', 'kasir@cineops.id')->firstOrFail();

        $this->actingAs($kasir)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('1. Dashboard Pemesanan (Kasir)')
            ->assertSee('2. CRUD Manajerial')
            ->assertSee('3. Milestone 1–4 & Pengujian');

        $this->actingAs($kasir)
            ->get(route('buyer.browse'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_pembeli_can_access_browse_and_is_blocked_from_admin_dashboard(): void
    {
        $pembeli = User::where('email', 'pembeli@cineops.id')->firstOrFail();

        $this->actingAs($pembeli)
            ->get(route('buyer.browse'))
            ->assertOk()
            ->assertSee('Dune: Part Two');

        $this->actingAs($pembeli)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('buyer.browse'));
    }

    public function test_multi_tenant_isolation_blocks_cross_tenant_movie_update(): void
    {
        $auroraKasir = User::where('email', 'kasir@aurora.id')->firstOrFail();
        $cineopsMovie = Movie::where('tenant_id', 1)->firstOrFail();

        $this->actingAs($auroraKasir)
            ->put(route('admin.crud.movie.update', $cineopsMovie->id_movie), [
                'judul_movie' => 'Hacked Title',
                'genre' => 'Action',
                'duration_minutes' => 100,
                'age_rating' => '13+',
                'status' => 'now_showing',
            ])
            ->assertForbidden();
    }

    public function test_pembeli_cannot_view_other_buyers_receipt(): void
    {
        $otherBuyer = User::factory()->create([
            'tenant_id' => 1,
            'role' => User::ROLE_PEMBELI,
        ]);
        $order = Pesanan::where('tenant_id', 1)->firstOrFail();

        $this->actingAs($otherBuyer)
            ->get(route('orders.receipt', $order->id_pesanan))
            ->assertForbidden();
    }
}
