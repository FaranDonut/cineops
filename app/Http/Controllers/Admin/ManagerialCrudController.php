<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesananMakanan;
use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pelanggan;
use App\Services\ShowtimeScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManagerialCrudController extends Controller
{
    public function __construct(private readonly ShowtimeScheduleService $scheduleService)
    {
    }

    /**
     * Aturan Pemisahan Alur:
     * Operasi pada pesanan, tiket, atau detail_pesanan_makanan menyentuh SP/Function/Trigger,
     * sehingga diarahkan ke Dashboard Pemesanan (Kasir).
     */
    public function redirectTransactional(): RedirectResponse
    {
        return redirect()
            ->route('admin.dashboard', ['context' => 'pos'])
            ->with('warning', 'Operasi pada pesanan, tiket, atau detail F&B melibatkan Stored Procedure, Function, dan Trigger. Proses dialihkan ke Dashboard Pemesanan (Kasir).');
    }

    // ===== MOVIE =====
    public function storeMovie(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:100'],
            'genre' => ['required', 'string', 'max:50'],
        ]);

        Movie::create($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Film berhasil ditambahkan.');
    }

    public function updateMovie(Request $request, Movie $movie): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:100'],
            'genre' => ['required', 'string', 'max:50'],
        ]);

        $movie->update($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Data film diperbarui.');
    }

    public function destroyMovie(Movie $movie): RedirectResponse
    {
        if ($movie->jadwalTayang()->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Film masih dipakai di jadwal tayang (FK) dan tidak dapat dihapus.');
        }

        $movie->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Film dihapus.');
    }

    // ===== JADWAL TAYANG =====
    public function storeJadwal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_movie' => ['required', 'integer', 'exists:movie,id_movie'],
            'studio' => ['required', 'string', 'max:50'],
            'jam_tayang' => ['required', 'date'],
            'harga_tiket' => ['required', 'integer', 'min:10000'],
            'stok_kursi' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        $this->scheduleService->create($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Jadwal tayang berhasil ditambahkan.');
    }

    public function updateJadwal(Request $request, JadwalTayang $jadwal): RedirectResponse
    {
        $data = $request->validate([
            'id_movie' => ['required', 'integer', 'exists:movie,id_movie'],
            'studio' => ['required', 'string', 'max:50'],
            'jam_tayang' => ['required', 'date'],
            'harga_tiket' => ['required', 'integer', 'min:10000'],
            'stok_kursi' => ['required', 'integer', 'min:0', 'max:120'],
        ]);

        $this->scheduleService->update($jadwal, $data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Jadwal tayang diperbarui.');
    }

    public function destroyJadwal(JadwalTayang $jadwal): RedirectResponse
    {
        if ($jadwal->tiket()->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Jadwal sudah memiliki tiket terjual (FK) dan tidak dapat dihapus.');
        }

        $jadwal->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Jadwal tayang dihapus.');
    }

    // ===== MAKANAN & MINUMAN =====
    public function storeFnb(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'in:Makanan,Minuman,Snack,Combo'],
            'harga' => ['required', 'integer', 'min:1000'],
            'stok' => ['required', 'integer', 'min:0'],
        ]);

        MakananMinuman::create($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Menu F&B ditambahkan.');
    }

    public function updateFnb(Request $request, MakananMinuman $fnb): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'in:Makanan,Minuman,Snack,Combo'],
            'harga' => ['required', 'integer', 'min:1000'],
            'stok' => ['required', 'integer', 'min:0'],
        ]);

        $fnb->update($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Menu F&B diperbarui.');
    }

    public function destroyFnb(MakananMinuman $fnb): RedirectResponse
    {
        if (DetailPesananMakanan::where('id_makanan', $fnb->id_makanan)->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Menu F&B sudah ada di riwayat transaksi (FK).');
        }

        $fnb->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Menu F&B dihapus.');
    }

    // ===== PELANGGAN =====
    public function storePelanggan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', 'unique:pelanggan,email'],
        ]);

        Pelanggan::create($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function updatePelanggan(Request $request, Pelanggan $pelanggan): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pelanggan', 'email')->ignore($pelanggan->id_pelanggan, 'id_pelanggan')],
        ]);

        $pelanggan->update($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Data pelanggan diperbarui.');
    }

    public function destroyPelanggan(Pelanggan $pelanggan): RedirectResponse
    {
        if ($pelanggan->pesanan()->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Pelanggan memiliki riwayat pesanan (FK) dan tidak dapat dihapus.');
        }

        $pelanggan->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Pelanggan dihapus.');
    }
}
