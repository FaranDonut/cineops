<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pesanan;
use App\Services\CheckoutService;
use App\Support\PosSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function browse(): View
    {
        $movies = Movie::with(['jadwalTayang' => fn ($q) => $q->orderBy('jam_tayang')])
            ->orderBy('judul')
            ->get();

        return view('buyer.browse', compact('movies'));
    }

    public function showtime(JadwalTayang $jadwal): View
    {
        $jadwal->load('movie');
        $fnbItems = MakananMinuman::where('stok', '>', 0)
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get();

        return view('buyer.showtime', compact('jadwal', 'fnbItems'));
    }

    public function checkout(Request $request, CheckoutService $checkoutService): RedirectResponse
    {
        $data = $request->validate([
            'id_jadwal' => ['required', 'integer', 'exists:jadwal_tayang,id_jadwal'],
            'seat_codes' => ['required', 'array', 'min:1'],
            'seat_codes.*' => ['string', 'max:10'],
            'fnb_items' => ['nullable', 'array'],
            'fnb_items.*.id_makanan' => ['integer'],
            'fnb_items.*.jumlah' => ['integer', 'min:0'],
            'metode_bayar' => ['required', 'in:QRIS,Transfer,Kartu'],
        ]);

        $pesanan = $checkoutService->checkout($data);

        return redirect()
            ->route('orders.receipt', $pesanan->id_pesanan)
            ->with('success', "E-Tiket {$pesanan->order_code} berhasil diterbitkan!");
    }

    public function myOrders(): View
    {
        $orders = Pesanan::where('id_pelanggan', PosSession::pelangganId())
            ->with(['tiket.jadwal.movie', 'detailMakanan.makanan'])
            ->orderByDesc('id_pesanan')
            ->get();

        return view('buyer.orders', compact('orders'));
    }
}
