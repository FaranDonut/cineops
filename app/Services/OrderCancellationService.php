<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderCancellationService
{
    public function cancelOrRefund(Pesanan $pesanan, string $targetStatus = 'Dibatalkan'): Pesanan
    {
        if (! in_array($targetStatus, ['Dibatalkan', 'Refund'], true)) {
            $targetStatus = 'Dibatalkan';
        }

        return DB::transaction(function () use ($pesanan, $targetStatus) {
            $locked = Pesanan::where('id_pesanan', $pesanan->id_pesanan)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status_bayar, ['Dibatalkan', 'Refund'], true)) {
                throw ValidationException::withMessages([
                    'status_bayar' => 'Pesanan ini sudah dibatalkan atau di-refund sebelumnya.',
                ]);
            }

            // Menghapus baris tiket & detail_pesanan_makanan memicu trg_tiket_after_delete & trg_detail_after_delete
            // yang otomatis memulihkan stok_kursi jadwal_tayang dan stok makanan_minuman.
            $locked->tiket()->delete();
            $locked->detailMakanan()->delete();

            $locked->update([
                'status_bayar' => $targetStatus,
            ]);

            DB::table('log_aktivitas_milestone')->insert([
                'kategori' => 'TRANSAKSI',
                'aksi' => "{$targetStatus} {$locked->order_code}",
                'status' => $targetStatus,
                'detail' => "Pesanan {$locked->order_code} diubah menjadi {$targetStatus}; kursi dan stok F&B dipulihkan via Trigger AFTER DELETE.",
                'durasi_ms' => 0,
                'dieksekusi_oleh' => auth()->user()?->email ?? 'system',
                'dibuat_pada' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function markAsPaid(Pesanan $pesanan, string $method = 'Tunai', int $amountPaid = 0): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $method, $amountPaid) {
            $locked = Pesanan::where('id_pesanan', $pesanan->id_pesanan)->lockForUpdate()->firstOrFail();

            if ($locked->status_bayar !== 'Pending') {
                throw ValidationException::withMessages([
                    'status_bayar' => 'Hanya pesanan Pending yang dapat dilunasi.',
                ]);
            }

            $total = max(0, (int) $locked->total_bayar);
            $paid = $amountPaid > 0 ? $amountPaid : $total;

            if ($method === 'Tunai' && $paid < $total) {
                throw ValidationException::withMessages([
                    'uang_dibayar' => 'Uang dibayar kurang dari total tagihan.',
                ]);
            }

            $locked->update(['metode_bayar' => $method]);

            DB::statement('CALL sp_selesaikan_pesanan(?, ?, ?, ?)', [
                $locked->id_pesanan,
                (int) $locked->diskon,
                (int) $locked->pajak,
                $paid,
            ]);

            Payment::create([
                'tenant_id' => $locked->tenant_id,
                'id_pesanan' => $locked->id_pesanan,
                'method' => $method,
                'amount_paid' => $paid,
                'change_amount' => max(0, $paid - $total),
                'reference_no' => 'PAY-' . strtoupper(Str::random(8)),
                'paid_at' => now(),
            ]);

            return $locked->fresh();
        });
    }
}
