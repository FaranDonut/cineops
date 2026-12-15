<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cinema;
use App\Models\DetailPesananMakanan;
use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pelanggan;
use App\Models\SeatTier;
use App\Models\Studio;
use App\Models\StudioSeat;
use App\Models\User;
use App\Services\ShowtimeScheduleService;
use App\Services\StudioSeatBuilderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ManagerialCrudController extends Controller
{
    public function __construct(
        private readonly ShowtimeScheduleService $scheduleService,
        private readonly StudioSeatBuilderService $seatBuilderService
    ) {
    }

    /**
     * Aturan Pemisahan Alur:
     * Operasi transaksi yang menyentuh SP/Function/Trigger (pesanan, tiket, detail_pesanan_makanan)
     * wajib diarahkan ke Dashboard Pemesanan (Kasir), bukan dieksekusi di CRUD Manajerial.
     */
    public function redirectTransactional(): RedirectResponse
    {
        return redirect()
            ->route('admin.dashboard', ['context' => 'pos'])
            ->with('warning', 'Operasi pada pesanan, tiket, atau detail F&B melibatkan Stored Procedure, Function, dan Trigger. Proses dialihkan ke Dashboard Pemesanan (Kasir).');
    }

    // ===== CINEMAS (CABANG BIOSKOP) =====
    public function storeCinema(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        Cinema::create(array_merge($data, ['tenant_id' => $tenantId]));

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Cabang bioskop berhasil ditambahkan.');
    }

    public function updateCinema(Request $request, Cinema $cinema): RedirectResponse
    {
        abort_if((int) $cinema->tenant_id !== (int) $request->user()->tenant_id, 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $cinema->update($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Cabang bioskop diperbarui.');
    }

    public function destroyCinema(Request $request, Cinema $cinema): RedirectResponse
    {
        abort_if((int) $cinema->tenant_id !== (int) $request->user()->tenant_id, 403);
        if ($cinema->studios()->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Cabang masih memiliki studio aktif dan tidak dapat dihapus.');
        }

        $cinema->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Cabang bioskop dihapus.');
    }

    // ===== SEAT TIERS =====
    public function storeSeatTier(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('seat_tiers', 'name')->where('tenant_id', $tenantId)],
            'price_modifier' => ['required', 'integer', 'min:0', 'max:500000'],
            'color_hex' => ['required', 'string', 'max:16'],
        ]);

        SeatTier::create(array_merge($data, ['tenant_id' => $tenantId]));

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Tier kursi berhasil ditambahkan.');
    }

    public function updateSeatTier(Request $request, SeatTier $tier): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        abort_if((int) $tier->tenant_id !== $tenantId, 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('seat_tiers', 'name')->where('tenant_id', $tenantId)->ignore($tier->id)],
            'price_modifier' => ['required', 'integer', 'min:0', 'max:500000'],
            'color_hex' => ['required', 'string', 'max:16'],
        ]);

        $tier->update($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Tier kursi diperbarui.');
    }

    public function destroySeatTier(Request $request, SeatTier $tier): RedirectResponse
    {
        abort_if((int) $tier->tenant_id !== (int) $request->user()->tenant_id, 403);
        if (StudioSeat::where('seat_tier_id', $tier->id)->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Tier masih dipakai oleh kursi studio.');
        }

        $tier->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Tier kursi dihapus.');
    }

    // ===== STAFF KASIR (USERS) =====
    public function storeStaff(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'cinema_id' => ['required', 'exists:cinemas,id'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        Cinema::where('tenant_id', $tenantId)->findOrFail((int) $data['cinema_id']);

        User::create([
            'tenant_id' => $tenantId,
            'cinema_id' => (int) $data['cinema_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_KASIR,
        ]);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Akun kasir baru berhasil ditambahkan.');
    }

    public function destroyStaff(Request $request, User $staff): RedirectResponse
    {
        abort_if((int) $staff->tenant_id !== (int) $request->user()->tenant_id, 403);
        if ((int) $staff->id === (int) $request->user()->id) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Tidak dapat menghapus akun kasir yang sedang aktif login.');
        }

        $staff->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Akun kasir dihapus.');
    }

    // ===== PELANGGAN =====
    public function storePelanggan(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pelanggan', 'email')->where('tenant_id', $tenantId)],
        ]);

        Pelanggan::create(array_merge($data, ['tenant_id' => $tenantId]));

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function updatePelanggan(Request $request, Pelanggan $pelanggan): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        abort_if((int) $pelanggan->tenant_id !== $tenantId, 403);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pelanggan', 'email')->where('tenant_id', $tenantId)->ignore($pelanggan->id_pelanggan, 'id_pelanggan')],
        ]);

        $pelanggan->update($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Data pelanggan diperbarui.');
    }

    public function destroyPelanggan(Request $request, Pelanggan $pelanggan): RedirectResponse
    {
        abort_if((int) $pelanggan->tenant_id !== (int) $request->user()->tenant_id, 403);
        if ($pelanggan->pesanan()->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Pelanggan memiliki riwayat pesanan (FK) dan tidak dapat dihapus.');
        }

        $pelanggan->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Pelanggan dihapus.');
    }

    // ===== MOVIE =====
    public function storeMovie(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:120'],
            'genre' => ['required', 'string', 'max:60'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'age_rating' => ['required', 'string', 'max:15'],
            'status' => ['required', 'in:now_showing,coming_soon,archived'],
            'synopsis' => ['nullable', 'string', 'max:1000'],
        ]);

        Movie::create(array_merge($data, ['tenant_id' => $tenantId]));

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Film berhasil ditambahkan.');
    }

    public function updateMovie(Request $request, Movie $movie): RedirectResponse
    {
        abort_if((int) $movie->tenant_id !== (int) $request->user()->tenant_id, 403);
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:120'],
            'genre' => ['required', 'string', 'max:60'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'age_rating' => ['required', 'string', 'max:15'],
            'status' => ['required', 'in:now_showing,coming_soon,archived'],
            'synopsis' => ['nullable', 'string', 'max:1000'],
        ]);

        $movie->update($data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Data film diperbarui.');
    }

    public function destroyMovie(Request $request, Movie $movie): RedirectResponse
    {
        abort_if((int) $movie->tenant_id !== (int) $request->user()->tenant_id, 403);
        if ($movie->jadwalTayang()->whereHas('tiket')->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Film sudah memiliki tiket terjual dan tidak dapat dihapus.');
        }

        $movie->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Film dihapus.');
    }

    // ===== STUDIO & SEAT MAP BUILDER =====
    public function storeStudio(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'cinema_id' => ['required', 'exists:cinemas,id'],
            'name' => ['required', 'string', 'max:60', Rule::unique('studios', 'name')->where('cinema_id', $request->input('cinema_id'))],
            'rows_count' => ['required', 'integer', 'min:2', 'max:16'],
            'cols_count' => ['required', 'integer', 'min:4', 'max:20'],
        ]);

        $cinema = Cinema::where('tenant_id', $tenantId)->findOrFail((int) $data['cinema_id']);

        $studio = Studio::create([
            'tenant_id' => $tenantId,
            'cinema_id' => $cinema->id,
            'name' => $data['name'],
            'rows_count' => (int) $data['rows_count'],
            'cols_count' => (int) $data['cols_count'],
        ]);

        $this->seatBuilderService->generateGrid($studio, (int) $data['rows_count'], (int) $data['cols_count']);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', "Studio {$studio->name} & denah kursi berhasil dibuat.");
    }

    public function updateStudioGrid(Request $request, Studio $studio): RedirectResponse
    {
        abort_if((int) $studio->tenant_id !== (int) $request->user()->tenant_id, 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('studios', 'name')->where('cinema_id', $studio->cinema_id)->ignore($studio->id)],
            'rows_count' => ['required', 'integer', 'min:2', 'max:16'],
            'cols_count' => ['required', 'integer', 'min:4', 'max:20'],
            'regenerate' => ['nullable', 'boolean'],
        ]);

        $studio->update(['name' => $data['name']]);

        if ($request->boolean('regenerate')) {
            if ($studio->jadwalTayang()->whereHas('tiket')->exists()) {
                return redirect()->route('admin.dashboard', ['context' => 'crud'])
                    ->with('error', 'Studio memiliki tiket terjual; tidak dapat meregenerasi seluruh grid kursi.');
            }
            $this->seatBuilderService->generateGrid($studio, (int) $data['rows_count'], (int) $data['cols_count']);
        }

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', "Konfigurasi studio {$studio->name} diperbarui.");
    }

    public function updateStudioSeat(Request $request, StudioSeat $seat): RedirectResponse
    {
        $seat->load('studio');
        abort_if((int) $seat->studio->tenant_id !== (int) $request->user()->tenant_id, 403);

        $data = $request->validate([
            'seat_tier_id' => ['required', 'exists:seat_tiers,id'],
            'is_aisle' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        SeatTier::forTenant((int) $request->user()->tenant_id)->findOrFail((int) $data['seat_tier_id']);

        $seat->update([
            'seat_tier_id' => (int) $data['seat_tier_id'],
            'is_aisle' => $request->boolean('is_aisle'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', "Kursi {$seat->seat_code} diperbarui.");
    }

    public function destroyStudio(Request $request, Studio $studio): RedirectResponse
    {
        abort_if((int) $studio->tenant_id !== (int) $request->user()->tenant_id, 403);
        if ($studio->jadwalTayang()->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Studio masih dipakai pada jadwal tayang.');
        }
        $studio->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Studio dihapus.');
    }

    // ===== JADWAL TAYANG (Anti-Overlap) =====
    public function storeJadwal(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'id_movie' => ['required', 'integer'],
            'studio_id' => ['required', 'integer'],
            'jam_tayang' => ['required', 'date'],
            'harga_tiket' => ['required', 'integer', 'min:10000'],
        ]);

        $this->scheduleService->create($tenantId, $data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Jadwal tayang berhasil dijadwalkan.');
    }

    public function updateJadwal(Request $request, JadwalTayang $jadwal): RedirectResponse
    {
        abort_if((int) $jadwal->tenant_id !== (int) $request->user()->tenant_id, 403);
        $data = $request->validate([
            'id_movie' => ['required', 'integer'],
            'studio_id' => ['required', 'integer'],
            'jam_tayang' => ['required', 'date'],
            'harga_tiket' => ['required', 'integer', 'min:10000'],
            'status' => ['required', 'in:scheduled,cancelled,completed'],
        ]);

        $this->scheduleService->update($jadwal, $data);

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Jadwal tayang diperbarui.');
    }

    public function destroyJadwal(Request $request, JadwalTayang $jadwal): RedirectResponse
    {
        abort_if((int) $jadwal->tenant_id !== (int) $request->user()->tenant_id, 403);
        if ($jadwal->tiket()->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Jadwal sudah memiliki tiket terjual dan tidak dapat dihapus.');
        }

        $jadwal->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Jadwal tayang dihapus.');
    }

    // ===== MAKANAN & MINUMAN (F&B) =====
    public function storeFnb(Request $request): RedirectResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'in:Makanan,Minuman,Snack,Combo'],
            'harga' => ['required', 'integer', 'min:1000'],
            'stok' => ['required', 'integer', 'min:0'],
            'min_stock_alert' => ['required', 'integer', 'min:1'],
        ]);

        MakananMinuman::create(array_merge($data, [
            'tenant_id' => $tenantId,
            'is_available' => true,
        ]));

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Menu F&B ditambahkan.');
    }

    public function updateFnb(Request $request, MakananMinuman $fnb): RedirectResponse
    {
        abort_if((int) $fnb->tenant_id !== (int) $request->user()->tenant_id, 403);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'in:Makanan,Minuman,Snack,Combo'],
            'harga' => ['required', 'integer', 'min:1000'],
            'stok' => ['required', 'integer', 'min:0'],
            'min_stock_alert' => ['required', 'integer', 'min:1'],
            'is_available' => ['boolean'],
        ]);

        $fnb->update(array_merge($data, ['is_available' => $request->boolean('is_available', true)]));

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Menu F&B diperbarui.');
    }

    public function destroyFnb(Request $request, MakananMinuman $fnb): RedirectResponse
    {
        abort_if((int) $fnb->tenant_id !== (int) $request->user()->tenant_id, 403);
        if (DetailPesananMakanan::where('id_makanan', $fnb->id_makanan)->exists()) {
            return redirect()->route('admin.dashboard', ['context' => 'crud'])
                ->with('error', 'Menu F&B sudah ada di riwayat transaksi (FK).');
        }

        $fnb->delete();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])->with('success', 'Menu F&B dihapus.');
    }
}
