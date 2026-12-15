<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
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

    public function test_kasir_can_login_and_access_3_context_dashboard(): void
    {
        $this->post(route('login.submit'), [
            'email' => 'kasir@cineops.id',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->asKasir()
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('1. Dashboard Pemesanan (Kasir)')
            ->assertSee('2. CRUD Manajerial')
            ->assertSee('3. Milestone 1–4 & Pengujian');

        $this->asKasir()
            ->get(route('buyer.browse'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_pembeli_can_login_browse_and_is_blocked_from_admin(): void
    {
        $budi = Pelanggan::where('email', 'budi@example.com')->firstOrFail();

        $this->post(route('login.submit'), [
            'email' => $budi->email,
            'password' => $budi->no_hp,
        ])->assertRedirect(route('buyer.browse'));

        $this->asPembeli($budi)
            ->get(route('buyer.browse'))
            ->assertOk()
            ->assertSee('Dune: Part Two');

        $this->asPembeli($budi)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('buyer.browse'));
    }

    public function test_pembeli_can_register_into_pelanggan_table(): void
    {
        $this->post(route('register.submit'), [
            'nama' => 'Rina Uji',
            'email' => 'rina.uji@example.com',
            'no_hp' => '081999888777',
        ])->assertRedirect(route('buyer.browse'));

        $this->assertDatabaseHas('pelanggan', ['email' => 'rina.uji@example.com']);
    }

    public function test_pembeli_cannot_view_other_buyers_receipt(): void
    {
        $siti = Pelanggan::where('email', 'siti@example.com')->firstOrFail();
        $budiOrder = Pesanan::where('id_pelanggan', 1)->firstOrFail();

        $this->asPembeli($siti)
            ->get(route('orders.receipt', $budiOrder->id_pesanan))
            ->assertForbidden();
    }
}
