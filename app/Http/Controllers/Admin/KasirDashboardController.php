<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalTayang;
use App\Models\MakananMinuman;
use App\Models\Movie;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Services\MilestoneService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasirDashboardController extends Controller
{
    public function index(Request $request, MilestoneService $milestoneService): View
    {
        $activeContext = in_array($request->query('context'), ['pos', 'crud', 'milestone'], true)
            ? $request->query('context')
            : 'pos';

        // Konteks 1: Dashboard Pemesanan (Kasir)
        $showtimes = JadwalTayang::with('movie')
            ->orderBy('jam_tayang')
            ->get();

        $fnbItems = MakananMinuman::orderBy('kategori')
            ->orderBy('nama')
            ->get();

        $pelangganList = Pelanggan::orderBy('nama')->get();

        $orderSearch = trim((string) $request->query('order_q', ''));
        $orderStatus = (string) $request->query('order_status', '');

        $recentOrders = Pesanan::with(['pelanggan', 'tiket.jadwal.movie', 'detailMakanan.makanan'])
            ->when($orderSearch !== '', function ($q) use ($orderSearch) {
                $q->where(function ($sub) use ($orderSearch) {
                    $num = (int) preg_replace('/\D+/', '', $orderSearch);
                    if ($num > 0) {
                        $sub->where('id_pesanan', $num);
                    }
                    $sub->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$orderSearch}%"));
                });
            })
            ->when(in_array($orderStatus, ['Pending', 'Lunas', 'Dibatalkan'], true), fn ($q) => $q->where('status_bayar', $orderStatus))
            ->orderByDesc('id_pesanan')
            ->limit(30)
            ->get();

        // KPI Ringkas (menggunakan Function MySQL fn_total_bayar)
        $todayStats = DB::selectOne(
            'SELECT
                COUNT(*) AS orders_count,
                COALESCE(SUM(CASE WHEN status_bayar = "Lunas" THEN fn_total_bayar(id_pesanan) ELSE 0 END), 0) AS revenue
             FROM pesanan
             WHERE DATE(tanggal_pesan) = CURDATE() AND status_bayar <> "Dibatalkan"'
        );
        $todayRevenue = (int) ($todayStats->revenue ?? 0);
        $todayOrdersCount = (int) ($todayStats->orders_count ?? 0);
        $lowStockCount = MakananMinuman::where('stok', '<=', 15)->count();

        // Okupansi Studio Live
        $occupancyRows = DB::select(
            'SELECT
                j.id_jadwal,
                m.judul,
                j.studio,
                j.jam_tayang,
                j.stok_kursi,
                COUNT(t.id_tiket) AS terjual,
                CASE WHEN (COUNT(t.id_tiket) + j.stok_kursi) = 0 THEN 0
                     ELSE ROUND((COUNT(t.id_tiket) / (COUNT(t.id_tiket) + j.stok_kursi)) * 100, 1)
                END AS okupansi_persen
             FROM jadwal_tayang j
             JOIN movie m ON m.id_movie = j.id_movie
             LEFT JOIN tiket t ON t.id_jadwal = j.id_jadwal
             GROUP BY j.id_jadwal, m.judul, j.studio, j.jam_tayang, j.stok_kursi
             ORDER BY j.jam_tayang ASC
             LIMIT 10'
        );

        // Konteks 2: CRUD Manajerial (4 tabel master ERD)
        $crudSearch = trim((string) $request->query('q', ''));
        $movies = Movie::when($crudSearch !== '', fn ($q) => $q->where('judul', 'like', "%{$crudSearch}%"))
            ->orderByDesc('id_movie')
            ->get();

        $allShowtimes = JadwalTayang::with('movie')
            ->orderByDesc('jam_tayang')
            ->get();

        $allFnb = MakananMinuman::when($crudSearch !== '', fn ($q) => $q->where('nama', 'like', "%{$crudSearch}%"))
            ->orderBy('nama')
            ->get();

        // Konteks 3: Milestone 1-4 & Pengujian
        $db = DB::connection();
        $schemaAudit = $milestoneService->getSchemaAudit($db);
        $analytics = $milestoneService->getAnalytics($db);
        $grantsAudit = $milestoneService->getTwoRoleGrantsAudit();
        $rekapHarian = DB::table('rekap_harian_bioskop')->orderByDesc('tanggal_rekap')->limit(7)->get();
        $arsipPesanan = DB::table('arsip_pesanan')->orderByDesc('diarsipkan_pada')->limit(7)->get();

        return view('admin.dashboard', compact(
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
            'schemaAudit',
            'analytics',
            'grantsAudit',
            'rekapHarian',
            'arsipPesanan'
        ));
    }

    public function exportReportCsv(): StreamedResponse
    {
        $rows = DB::select('SELECT * FROM v_rekap_pesanan_bioskop ORDER BY id_pesanan DESC');

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Pelanggan', 'Tanggal', 'Film', 'Kursi', 'Makanan', 'Total Tiket', 'Total F&B', 'Total Bayar', 'Metode', 'Status']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->id_pesanan,
                    $row->nama,
                    $row->tanggal_pesan,
                    $row->judul,
                    $row->kursi,
                    $row->makanan,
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
