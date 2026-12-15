<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function browse(Request $request): View
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;

        $movies = Movie::forTenant($tenantId)
            ->where('status', 'now_showing')
            ->with(['jadwalTayang' => function ($q) {
                $q->where('status', 'scheduled')
                    ->with(['cinema', 'studioModel'])
                    ->orderBy('jam_tayang');
            }])
            ->orderBy('judul')
            ->get();

        return view('buyer.browse', compact('user', 'movies'));
    }

    public function showtime(Request $request, JadwalTayang $jadwal): View
    {
        $user = $request->user();
        abort_if((int) $jadwal->tenant_id !== (int) $user->tenant_id, 403);

        $jadwal->load(['movie', 'cinema', 'studioModel']);
        $fnbItems = MakananMinuman::forTenant((int) $user->tenant_id)
            ->where('is_available', true)
            ->where('stok', '>', 0)
            ->orderBy('kategori')
            ->get();

        return view('buyer.showtime', compact('user', 'jadwal', 'fnbItems'));
    }

    public function checkout(Request $request, CheckoutService $checkoutService): RedirectResponse
    {
        $data = $request->validate([
            'id_jadwal' => ['required', 'integer'],
            'seat_ids' => ['required', 'array', 'min:1'],
            'seat_ids.*' => ['integer'],
            'fnb_items' => ['nullable', 'array'],
            'fnb_items.*.id_makanan' => ['integer'],
            'fnb_items.*.jumlah' => ['integer', 'min:0'],
            'metode_bayar' => ['required', 'in:QRIS,Transfer,Kartu'],
        ]);

        $data['status_bayar'] = 'Lunas';
        $pesanan = $checkoutService->checkout($data, $request->user());

        return redirect()
            ->route('orders.receipt', $pesanan->id_pesanan)
            ->with('success', "E-Tiket {$pesanan->order_code} berhasil diterbitkan!");
    }

    public function myOrders(Request $request): View
    {
        $user = $request->user();
        $pelangganIds = Pelanggan::forTenant((int) $user->tenant_id)
            ->where('user_id', $user->id)
            ->pluck('id_pelanggan');

        $orders = Pesanan::forTenant((int) $user->tenant_id)
            ->whereIn('id_pelanggan', $pelangganIds)
            ->with(['tiket.jadwal.movie', 'tiket.jadwal.cinema', 'detailMakanan.makanan'])
            ->orderByDesc('id_pesanan')
            ->get();

        return view('buyer.orders', compact('user', 'orders'));
    }
}
