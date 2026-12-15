<?php

namespace App\Services;

use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Support\PosSession;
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
    public function checkout(array $data): Pesanan
    {
        $seatCodes = array_values(array_unique(array_filter(array_map(
            static fn ($c) => strtoupper(trim((string) $c)),
            $data['seat_codes'] ?? []
        ))));
        $fnbItems = $data['fnb_items'] ?? [];
        $hasFnb = false;
        foreach ($fnbItems as $item) {
            if ((int) ($item['jumlah'] ?? 0) > 0) {
                $hasFnb = true;
                break;
            }
        }

        if (empty($seatCodes) && ! $hasFnb) {
            throw ValidationException::withMessages([
                'cart' => 'Pilih minimal 1 kursi atau 1 item makanan/minuman sebelum checkout.',
            ]);
        }

        $actor = PosSession::actorKey();

        return DB::transaction(function () use ($data, $seatCodes, $fnbItems, $actor) {
            $pelanggan = $this->resolvePelanggan($data);

            $jadwal = null;
            if (! empty($seatCodes)) {
                $jadwal = JadwalTayang::where('id_jadwal', (int) ($data['id_jadwal'] ?? 0))
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->seatLockService->assertNotLockedByOther($jadwal->id_jadwal, $seatCodes, $actor);

                $alreadySold = Tiket::where('id_jadwal', $jadwal->id_jadwal)
                    ->whereIn('kursi', $seatCodes)
                    ->lockForUpdate()
                    ->pluck('kursi')
                    ->all();

                if (! empty($alreadySold)) {
                    throw ValidationException::withMessages([
                        'seat_codes' => 'Kursi ' . implode(', ', $alreadySold) . ' baru saja terjual.',
                    ]);
                }

                if ($jadwal->stok_kursi < count($seatCodes)) {
                    throw ValidationException::withMessages([
                        'seat_codes' => 'Stok kursi jadwal tidak mencukupi.',
                    ]);
                }
            }

            // Validasi stok F&B dengan lockForUpdate sebelum SP dipanggil
            $validFnb = [];
            foreach ($fnbItems as $item) {
                $idMakanan = (int) ($item['id_makanan'] ?? 0);
                $qty = (int) ($item['jumlah'] ?? 0);
                if ($idMakanan <= 0 || $qty <= 0) {
                    continue;
                }

                $fnb = MakananMinuman::where('id_makanan', $idMakanan)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($fnb->stok < $qty) {
                    throw ValidationException::withMessages([
                        'fnb_items' => "Stok {$fnb->nama} tidak mencukupi (tersisa {$fnb->stok}).",
                    ]);
                }

                $validFnb[] = ['id_makanan' => $idMakanan, 'jumlah' => $qty, 'harga' => (int) $fnb->harga];
            }

            $metode = (string) ($data['metode_bayar'] ?? 'QRIS');
            $statusBayar = PosSession::isPembeli() ? 'Lunas' : (string) ($data['status_bayar'] ?? 'Lunas');

            // Validasi uang tunai sebelum mutasi DB
            if ($metode === 'Tunai' && $statusBayar === 'Lunas') {
                $estTotal = ($jadwal ? count($seatCodes) * (int) $jadwal->harga_tiket : 0);
                foreach ($validFnb as $vf) {
                    $estTotal += $vf['jumlah'] * $vf['harga'];
                }
                $uangDibayar = max(0, (int) ($data['uang_dibayar'] ?? 0));
                if ($uangDibayar > 0 && $uangDibayar < $estTotal) {
                    throw ValidationException::withMessages([
                        'uang_dibayar' => 'Nominal tunai kurang dari total bayar.',
                    ]);
                }
            }

            // 1. Panggil Stored Procedure sp_buat_pesanan
            $spOrder = DB::selectOne('CALL sp_buat_pesanan(?, ?, ?)', [
                $pelanggan->id_pelanggan,
                $metode,
                $statusBayar,
            ]);
            $pesananId = (int) $spOrder->id_pesanan_baru;

            // 2. Panggil SP sp_pesan_tiket (memicu trg_tiket_before_insert & trg_tiket_after_insert)
            if ($jadwal && ! empty($seatCodes)) {
                foreach ($seatCodes as $code) {
                    DB::statement('CALL sp_pesan_tiket(?, ?, ?)', [$pesananId, $jadwal->id_jadwal, $code]);
                }
                $this->seatLockService->releaseMany($jadwal->id_jadwal, $seatCodes);
            }

            // 3. Panggil SP sp_tambah_makanan (memicu trg_detail_before_insert & trg_detail_after_insert)
            foreach ($validFnb as $vf) {
                DB::statement('CALL sp_tambah_makanan(?, ?, ?)', [$pesananId, $vf['id_makanan'], $vf['jumlah']]);
            }

            return Pesanan::with(['pelanggan', 'tiket.jadwal.movie', 'detailMakanan.makanan'])
                ->findOrFail($pesananId);
        });
    }

    private function resolvePelanggan(array $data): Pelanggan
    {
        if (PosSession::isPembeli() && PosSession::pelangganId()) {
            return Pelanggan::findOrFail(PosSession::pelangganId());
        }

        if (! empty($data['id_pelanggan'])) {
            return Pelanggan::findOrFail((int) $data['id_pelanggan']);
        }

        $name = trim((string) ($data['customer_name'] ?? 'Pelanggan Walk-In'));
        $phone = trim((string) ($data['customer_phone'] ?? '0800000000'));
        $email = 'walkin-' . Str::slug($name ?: 'guest') . '-' . now()->format('Ymd') . '@local.pos';

        return Pelanggan::firstOrCreate(
            ['email' => $email],
            ['nama' => $name ?: 'Pelanggan Walk-In', 'no_hp' => $phone ?: '0800000000']
        );
    }
}
