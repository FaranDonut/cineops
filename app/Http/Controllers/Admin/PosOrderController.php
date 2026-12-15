<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Services\CheckoutService;
use App\Services\OrderCancellationService;
use App\Support\PosSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosOrderController extends Controller
{
    public function checkout(Request $request, CheckoutService $checkoutService): RedirectResponse
    {
        $data = $request->validate([
            'id_jadwal' => ['nullable', 'integer'],
            'id_pelanggan' => ['nullable', 'integer'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'seat_codes' => ['nullable', 'array'],
            'seat_codes.*' => ['string', 'max:10'],
            'fnb_items' => ['nullable', 'array'],
            'fnb_items.*.id_makanan' => ['integer'],
            'fnb_items.*.jumlah' => ['integer', 'min:0'],
            'metode_bayar' => ['required', 'in:QRIS,Transfer,Tunai,Kartu'],
            'status_bayar' => ['required', 'in:Pending,Lunas'],
            'uang_dibayar' => ['nullable', 'integer', 'min:0'],
        ]);

        $pesanan = $checkoutService->checkout($data);

        return redirect()
            ->route('orders.receipt', $pesanan->id_pesanan)
            ->with('success', "Transaksi {$pesanan->order_code} berhasil diproses.");
    }

    public function markPaid(Request $request, Pesanan $pesanan, OrderCancellationService $service): RedirectResponse
    {
        $data = $request->validate([
            'metode_bayar' => ['nullable', 'in:QRIS,Transfer,Tunai,Kartu'],
        ]);

        $service->markAsPaid($pesanan, $data['metode_bayar'] ?? null);

        return redirect()
            ->route('admin.dashboard', ['context' => 'pos'])
            ->with('success', "Pesanan {$pesanan->order_code} telah dilunasi.");
    }

    public function cancel(Pesanan $pesanan, OrderCancellationService $service): RedirectResponse
    {
        $service->cancel($pesanan);

        return redirect()
            ->route('admin.dashboard', ['context' => 'pos'])
            ->with('success', "Pesanan {$pesanan->order_code} dibatalkan via sp_batalkan_pesanan. Kursi & stok F&B telah dipulihkan.");
    }

    public function receipt(Pesanan $pesanan): View
    {
        $pesanan->load(['pelanggan', 'tiket.jadwal.movie', 'detailMakanan.makanan']);

        if (PosSession::isPembeli() && (int) $pesanan->id_pelanggan !== (int) PosSession::pelangganId()) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        return view('orders.receipt', compact('pesanan'));
    }
}
