<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cinema;
use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\SeatTier;
use App\Models\Studio;
use App\Models\User;
use App\Services\MilestoneService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasirDashboardController extends Controller
{
    public function index(Request $request, MilestoneService $milestoneService): View
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        $activeContext = in_array($request->query('context'), ['pos', 'crud', 'milestone'], true)
            ? $request->query('context')
            : 'pos';

        // Data Konteks 1: Dashboard Pemesanan (Kasir)
        $showtimes = JadwalTayang::forTenant($tenantId)
            ->with(['movie', 'studioModel', 'cinema'])
            ->where('status', 'scheduled')
            ->orderBy('jam_tayang')
            ->get();

        $fnbItems = MakananMinuman::forTenant($tenantId)
            ->where('is_available', true)
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get();

        $pelangganList = Pelanggan::forTenant($tenantId)
            ->orderBy('nama')
            ->get();

        $orderSearch = trim((string) $request->query('order_q', ''));
        $orderStatus = (string) $request->query('order_status', '');

        $recentOrders = Pesanan::forTenant($tenantId)
            ->with(['pelanggan', 'tiket.jadwal.movie', 'detailMakanan.makanan'])
            ->when($orderSearch !== '', function ($q) use ($orderSearch) {
                $q->where(function ($sub) use ($orderSearch) {
                    $sub->where('order_code', 'like', "%{$orderSearch}%")
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$orderSearch}%"));
                });
            })
            ->when(in_array($orderStatus, ['Pending', 'Lunas', 'Dibatalkan', 'Refund'], true), fn ($q) => $q->where('status_bayar', $orderStatus))
            ->orderByDesc('id_pesanan')
            ->limit(30)
            ->get();

        // KPI Ringkas & Okupansi Studio (menggunakan fn_okupansi_jadwal)
        $todayRevenue = (int) Pesanan::forTenant($tenantId)
            ->whereDate('tanggal_pesan', today())
            ->where('status_bayar', 'Lunas')
            ->sum('total_bayar');

        $todayOrdersCount = Pesanan::forTenant($tenantId)
            ->whereDate('tanggal_pesan', today())
            ->whereNotIn('status_bayar', ['Dibatalkan', 'Refund'])
            ->count();

        $lowStockCount = MakananMinuman::forTenant($tenantId)
            ->whereColumn('stok', '<=', 'min_stock_alert')
            ->count();

        $occupancyRows = DB::select(
            'SELECT j.id_jadwal, m.judul, j.studio, j.jam_tayang, j.stok_kursi, fn_okupansi_jadwal(j.id_jadwal) AS okupansi_persen
             FROM jadwal_tayang j
             JOIN movie m ON m.id_movie = j.id_movie
             WHERE j.tenant_id = ? AND j.status = "scheduled"
             ORDER BY j.jam_tayang ASC
             LIMIT 10',
            [$tenantId]
        );

        // Data Konteks 2: CRUD Manajerial
        $crudSearch = trim((string) $request->query('q', ''));
        $movies = Movie::forTenant($tenantId)
            ->when($crudSearch !== '', fn ($q) => $q->where('judul', 'like', "%{$crudSearch}%"))
            ->orderByDesc('id_movie')
            ->get();

        $allShowtimes = JadwalTayang::forTenant($tenantId)
            ->with(['movie', 'studioModel', 'cinema'])
            ->orderByDesc('jam_tayang')
            ->get();

        $allFnb = MakananMinuman::forTenant($tenantId)
            ->when($crudSearch !== '', fn ($q) => $q->where('nama', 'like', "%{$crudSearch}%"))
            ->orderBy('nama')
            ->get();

        $studios = Studio::forTenant($tenantId)
            ->with(['cinema', 'seats.tier'])
            ->orderBy('name')
            ->get();

        $seatTiers = SeatTier::forTenant($tenantId)->orderBy('price_modifier')->get();
        $cinemas = Cinema::where('tenant_id', $tenantId)->orderBy('name')->get();
        $staffUsers = User::where('tenant_id', $tenantId)
            ->where('role', User::ROLE_KASIR)
            ->with('cinema')
            ->orderBy('name')
            ->get();

        // Data Konteks 3: Milestone 1-4 & Pengujian
        $db = DB::connection();
        $schemaAudit = $milestoneService->getSchemaAudit($db);
        $analytics = $milestoneService->getAnalytics($db, $tenantId);
        $grantsAudit = $milestoneService->getTwoRoleGrantsAudit();
        $milestoneLogs = DB::table('log_aktivitas_milestone')
            ->orderByDesc('id_log')
            ->limit(12)
            ->get();
        $rekapHarian = DB::table('rekap_harian_bioskop')->orderByDesc('tanggal_rekap')->limit(7)->get();
        $arsipPesanan = DB::table('arsip_pesanan')->where('tenant_id', $tenantId)->orderByDesc('diarsipkan_pada')->limit(10)->get();

        return view('admin.dashboard', compact(
            'user',
            'activeContext',
            'showtimes',
            'fnbItems',
            'pelangganList',
            'recentOrders',
            'orderSearch',
            'orderStatus',
            'todayRevenue',
            'todayOrdersCount',
            'lowStockCount',
            'occupancyRows',
            'crudSearch',
            'movies',
            'allShowtimes',
            'allFnb',
            'studios',
            'seatTiers',
            'cinemas',
            'staffUsers',
            'schemaAudit',
            'analytics',
            'grantsAudit',
            'milestoneLogs',
            'rekapHarian',
            'arsipPesanan'
        ));
    }

    public function exportReportCsv(Request $request): StreamedResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $rows = DB::select(
            'SELECT * FROM v_rekap_pesanan_bioskop WHERE tenant_id = ? ORDER BY id_pesanan DESC',
            [$tenantId]
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Order Code', 'Pelanggan', 'Tanggal', 'Film', 'Kursi', 'F&B', 'Tiket', 'F&B Total', 'Total Bayar', 'Metode', 'Status']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->id_pesanan,
                    $row->order_code,
                    $row->nama,
                    $row->tanggal_pesan,
                    $row->judul,
                    $row->daftar_kursi,
                    $row->daftar_makanan,
                    $row->total_tiket,
                    $row->total_makanan,
                    $row->total_bayar,
                    $row->metode_bayar,
                    $row->status_bayar,
                ]);
            }
            fclose($out);
        }, 'laporan-penjualan-bioskop-' . now()->format('Ymd-His') . '.csv');
    }
}
