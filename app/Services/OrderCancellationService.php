<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCancellationService
{
    public function cancel(Pesanan $pesanan): Pesanan
    {
        return DB::transaction(function () use ($pesanan) {
            $locked = Pesanan::where('id_pesanan', $pesanan->id_pesanan)->lockForUpdate()->firstOrFail();

            if ($locked->status_bayar === 'Dibatalkan') {
                throw ValidationException::withMessages([
                    'status_bayar' => 'Pesanan ini sudah dibatalkan sebelumnya.',
                ]);
            }

            // Memanggil SP sp_batalkan_pesanan (menghapus tiket & detail -> trigger AFTER DELETE memulihkan stok)
            DB::statement('CALL sp_batalkan_pesanan(?)', [$locked->id_pesanan]);

            return $locked->fresh();
        });
    }

    public function markAsPaid(Pesanan $pesanan, ?string $method = null): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $method) {
            $locked = Pesanan::where('id_pesanan', $pesanan->id_pesanan)->lockForUpdate()->firstOrFail();

            if ($locked->status_bayar !== 'Pending') {
                throw ValidationException::withMessages([
                    'status_bayar' => 'Hanya pesanan Pending yang dapat dilunasi.',
                ]);
            }

            $locked->update([
                'metode_bayar' => $method ?: $locked->metode_bayar,
                'status_bayar' => 'Lunas',
            ]);

            return $locked->fresh();
        });
    }
}
