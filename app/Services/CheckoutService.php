<?php

namespace App\Services;

use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Payment;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\SeatLock;
use App\Models\StudioSeat;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private readonly SeatLockService $seatLockService)
    {
    }

    /**
     * Checkout atomik menggunakan DB::transaction + lockForUpdate + Stored Procedure + Trigger + Function.
     *
     * @param  array<string, mixed>  $data
     */
    public function checkout(array $data, User $actor): Pesanan
    {
        $tenantId = (int) ($actor->tenant_id ?? $data['tenant_id']);
        $seatIds = array_values(array_unique(array_map('intval', $data['seat_ids'] ?? [])));
        $fnbItems = $data['fnb_items'] ?? [];

        if (empty($seatIds) && empty($fnbItems)) {
            throw ValidationException::withMessages([
                'cart' => 'Pilih minimal 1 kursi atau 1 item makanan/minuman sebelum checkout.',
            ]);
        }

        return DB::transaction(function () use ($data, $actor, $tenantId, $seatIds, $fnbItems) {
            $this->seatLockService->purgeExpiredLocks();

            $pelanggan = $this->resolvePelanggan($tenantId, $data, $actor);

            $jadwal = null;
            $cinemaId = (int) ($actor->cinema_id ?? 1);
            if (! empty($seatIds)) {
                $jadwal = JadwalTayang::forTenant($tenantId)
                    ->where('id_jadwal', (int) $data['id_jadwal'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $cinemaId = (int) $jadwal->cinema_id;
            } elseif (! empty($data['cinema_id'])) {
                $cinemaId = (int) $data['cinema_id'];
            }

            $metode = (string) ($data['metode_bayar'] ?? 'QRIS');
            $statusBayar = (string) ($data['status_bayar'] ?? 'Lunas');
            if ($actor->isPembeli()) {
                $statusBayar = 'Lunas';
            }

            $orderCode = 'ORD-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));

            // 1. Panggil Stored Procedure sp_buat_pesanan
            $spOrder = DB::selectOne(
                'CALL sp_buat_pesanan(?, ?, ?, ?, ?, ?, ?)',
                [
                    $tenantId,
                    $cinemaId,
                    $pelanggan->id_pelanggan,
                    $actor->isKasir() ? $actor->id : null,
                    $metode,
                    $statusBayar === 'Lunas' ? 'Pending' : $statusBayar,
                    $orderCode,
                ]
            );
            $pesananId = (int) $spOrder->id_pesanan_baru;

            // 2. Proses kursi + panggil SP sp_pesan_tiket (memicu trg_tiket_before_insert & trg_tiket_after_insert)
            if ($jadwal && ! empty($seatIds)) {
                $seats = StudioSeat::where('studio_id', $jadwal->studio_id)
                    ->whereIn('id', $seatIds)
                    ->with('tier')
                    ->lockForUpdate()
                    ->get();

                if ($seats->count() !== count($seatIds)) {
                    throw ValidationException::withMessages([
                        'seat_ids' => 'Sebagian kursi tidak valid untuk studio jadwal ini.',
                    ]);
                }

                foreach ($seats as $seat) {
                    if ($seat->is_aisle || ! $seat->is_active) {
                        throw ValidationException::withMessages([
                            'seat_ids' => "Kursi {$seat->seat_code} nonaktif.",
                        ]);
                    }

                    $alreadySold = Tiket::where('id_jadwal', $jadwal->id_jadwal)
                        ->where('status', '!=', 'cancelled')
                        ->where(function ($q) use ($seat) {
                            $q->where('studio_seat_id', $seat->id)
                                ->orWhere('kursi', $seat->seat_code);
                        })
                        ->lockForUpdate()
                        ->exists();

                    if ($alreadySold) {
                        throw ValidationException::withMessages([
                            'seat_ids' => "Kursi {$seat->seat_code} baru saja terjual.",
                        ]);
                    }

                    $lock = SeatLock::where('id_jadwal', $jadwal->id_jadwal)
                        ->where('studio_seat_id', $seat->id)
                        ->lockForUpdate()
                        ->first();

                    if ($lock && (int) $lock->locked_by_user_id !== (int) $actor->id && $lock->expires_at->isFuture()) {
                        throw ValidationException::withMessages([
                            'seat_ids' => "Kursi {$seat->seat_code} sedang dikunci pengguna lain.",
                        ]);
                    }

                    $seatPrice = max(0, (int) $jadwal->harga_tiket + (int) ($seat->tier?->price_modifier ?? 0));
                    $ticketCode = 'TKT-' . strtoupper(Str::random(8));

                    DB::statement(
                        'CALL sp_pesan_tiket(?, ?, ?, ?, ?, ?, ?)',
                        [
                            $tenantId,
                            $pesananId,
                            $jadwal->id_jadwal,
                            $seat->id,
                            $seat->seat_code,
                            $seatPrice,
                            $ticketCode,
                        ]
                    );

                    if ($lock) {
                        $lock->delete();
                    }
                }
            }

            // 3. Proses F&B + panggil SP sp_tambah_makanan (memicu trg_detail_before_insert & trg_detail_after_insert)
            foreach ($fnbItems as $item) {
                $idMakanan = (int) ($item['id_makanan'] ?? 0);
                $qty = (int) ($item['jumlah'] ?? 0);
                if ($idMakanan <= 0 || $qty <= 0) {
                    continue;
                }

                $fnb = MakananMinuman::forTenant($tenantId)
                    ->where('id_makanan', $idMakanan)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($fnb->stok < $qty) {
                    throw ValidationException::withMessages([
                        'fnb_items' => "Stok {$fnb->nama} tidak mencukupi (tersisa {$fnb->stok}).",
                    ]);
                }

                DB::statement('CALL sp_tambah_makanan(?, ?, ?)', [$pesananId, $idMakanan, $qty]);
            }

            // 4. Hitung total via Function MySQL & selesaikan pembayaran via SP sp_selesaikan_pesanan
            $diskon = max(0, (int) ($data['diskon'] ?? 0));
            $pajak = max(0, (int) ($data['pajak'] ?? 0));
            $uangDibayar = max(0, (int) ($data['uang_dibayar'] ?? 0));

            if ($statusBayar === 'Lunas') {
                $totalRow = DB::selectOne('SELECT fn_total_tiket(?) AS t, fn_total_makanan(?) AS m', [$pesananId, $pesananId]);
                $computedTotal = max(0, (int) $totalRow->t + (int) $totalRow->m - $diskon + $pajak);
                if ($uangDibayar === 0) {
                    $uangDibayar = $computedTotal;
                }
                if ($metode === 'Tunai' && $uangDibayar < $computedTotal) {
                    throw ValidationException::withMessages([
                        'uang_dibayar' => 'Nominal tunai kurang dari total bayar.',
                    ]);
                }

                DB::statement('CALL sp_selesaikan_pesanan(?, ?, ?, ?)', [
                    $pesananId,
                    $diskon,
                    $pajak,
                    $uangDibayar,
                ]);

                Payment::create([
                    'tenant_id' => $tenantId,
                    'id_pesanan' => $pesananId,
                    'method' => $metode,
                    'amount_paid' => $uangDibayar,
                    'change_amount' => max(0, $uangDibayar - $computedTotal),
                    'reference_no' => 'PAY-' . strtoupper(Str::random(8)),
                    'paid_at' => now(),
                ]);
            } else {
                $totals = DB::selectOne(
                    'SELECT fn_total_tiket(?) AS t, fn_total_makanan(?) AS m',
                    [$pesananId, $pesananId]
                );
                Pesanan::where('id_pesanan', $pesananId)->update([
                    'subtotal_tiket' => (int) $totals->t,
                    'subtotal_makanan' => (int) $totals->m,
                    'diskon' => $diskon,
                    'pajak' => $pajak,
                    'total_bayar' => max(0, (int) $totals->t + (int) $totals->m - $diskon + $pajak),
                ]);
            }

            DB::table('log_aktivitas_milestone')->insert([
                'kategori' => 'TRANSAKSI',
                'aksi' => "POS Checkout {$orderCode}",
                'status' => $statusBayar,
                'detail' => "Order {$orderCode} oleh {$actor->name} ({$actor->role}), kursi: " . count($seatIds) . ", F&B items: " . count($fnbItems),
                'durasi_ms' => 0,
                'dieksekusi_oleh' => $actor->email,
                'dibuat_pada' => now(),
            ]);

            return Pesanan::with(['pelanggan', 'tiket.jadwal.movie', 'detailMakanan.makanan', 'payments'])
                ->findOrFail($pesananId);
        });
    }

    private function resolvePelanggan(int $tenantId, array $data, User $actor): Pelanggan
    {
        if (! empty($data['id_pelanggan'])) {
            return Pelanggan::forTenant($tenantId)->findOrFail((int) $data['id_pelanggan']);
        }

        if ($actor->isPembeli()) {
            return Pelanggan::firstOrCreate(
                ['tenant_id' => $tenantId, 'email' => $actor->email],
                [
                    'user_id' => $actor->id,
                    'nama' => $actor->name,
                    'no_hp' => $actor->phone ?? '0800000000',
                ]
            );
        }

        $name = trim((string) ($data['customer_name'] ?? 'Pelanggan Walk-In'));
        $phone = trim((string) ($data['customer_phone'] ?? '0800000000'));
        $email = 'walkin-' . Str::slug($name) . '-' . now()->format('Ymd') . '@local.pos';

        return Pelanggan::firstOrCreate(
            ['tenant_id' => $tenantId, 'email' => $email],
            ['nama' => $name, 'no_hp' => $phone]
        );
    }
}
