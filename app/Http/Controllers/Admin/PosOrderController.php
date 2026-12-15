<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Services\CheckoutService;
use App\Services\OrderCancellationService;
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
            'seat_ids' => ['nullable', 'array'],
            'seat_ids.*' => ['integer'],
            'fnb_items' => ['nullable', 'array'],
            'fnb_items.*.id_makanan' => ['integer'],
            'fnb_items.*.jumlah' => ['integer', 'min:0'],
            'metode_bayar' => ['required', 'in:QRIS,Transfer,Tunai,Kartu'],
            'status_bayar' => ['required', 'in:Pending,Lunas'],
            'diskon' => ['nullable', 'integer', 'min:0'],
            'pajak' => ['nullable', 'integer', 'min:0'],
            'uang_dibayar' => ['nullable', 'integer', 'min:0'],
        ]);

        $pesanan = $checkoutService->checkout($data, $request->user());

        return redirect()
            ->route('orders.receipt', $pesanan->id_pesanan)
            ->with('success', "Transaksi {$pesanan->order_code} berhasil diproses.");
    }

    public function markPaid(Request $request, Pesanan $pesanan, OrderCancellationService $service): RedirectResponse
    {
        abort_if((int) $pesanan->tenant_id !== (int) $request->user()->tenant_id, 403);

        $data = $request->validate([
            'metode_bayar' => ['required', 'in:QRIS,Transfer,Tunai,Kartu'],
            'uang_dibayar' => ['nullable', 'integer', 'min:0'],
        ]);

        $service->markAsPaid($pesanan, $data['metode_bayar'], (int) ($data['uang_dibayar'] ?? 0));

        return redirect()
            ->route('admin.dashboard', ['context' => 'pos'])
            ->with('success', "Pesanan {$pesanan->order_code} telah dilunasi.");
    }

    public function cancel(Request $request, Pesanan $pesanan, OrderCancellationService $service): RedirectResponse
    {
        abort_if((int) $pesanan->tenant_id !== (int) $request->user()->tenant_id, 403);

        $target = $pesanan->status_bayar === 'Lunas' ? 'Refund' : 'Dibatalkan';
        $service->cancelOrRefund($pesanan, $target);

        return redirect()
            ->route('admin.dashboard', ['context' => 'pos'])
            ->with('success', "Pesanan {$pesanan->order_code} diubah ke {$target}. Kursi & stok F&B telah dipulihkan.");
    }

    /**
     * Validasi & Check-In E-Tiket di pintu studio (mengubah status active -> used).
     */
    public function checkInTicket(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'ticket_code' => ['required', 'string', 'max:40'],
        ]);

        $code = strtoupper(trim($data['ticket_code']));
        $tiket = Tiket::where('tenant_id', $tenantId)
            ->where('ticket_code', $code)
            ->with(['pesanan', 'jadwal.movie'])
            ->first();

        if (! $tiket) {
            return redirect()->route('admin.dashboard', ['context' => 'pos'])
                ->with('error', "Kode tiket {$code} tidak ditemukan pada tenant ini.");
        }

        if ($tiket->pesanan?->status_bayar !== 'Lunas') {
            return redirect()->route('admin.dashboard', ['context' => 'pos'])
                ->with('error', "Tiket {$code} belum lunas (status: {$tiket->pesanan?->status_bayar}).");
        }

        if ($tiket->status === 'used') {
            return redirect()->route('admin.dashboard', ['context' => 'pos'])
                ->with('warning', "Tiket {$code} (Kursi {$tiket->kursi}) sudah pernah dipakai check-in.");
        }

        if ($tiket->status === 'cancelled') {
            return redirect()->route('admin.dashboard', ['context' => 'pos'])
                ->with('error', "Tiket {$code} sudah dibatalkan.");
        }

        $tiket->update(['status' => 'used']);

        return redirect()->route('admin.dashboard', ['context' => 'pos'])
            ->with('success', "Check-in berhasil: {$code} | {$tiket->jadwal?->movie?->judul} | Kursi {$tiket->kursi}.");
    }

    public function receipt(Request $request, Pesanan $pesanan): View
    {
        $user = $request->user();
        abort_if((int) $pesanan->tenant_id !== (int) $user->tenant_id, 403);

        $pesanan->load(['pelanggan', 'cinema', 'tiket.jadwal.movie', 'detailMakanan.makanan', 'payments']);

        if ($user->isPembeli() && (int) $pesanan->pelanggan?->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        return view('orders.receipt', compact('pesanan', 'user'));
    }
}
