<?php

namespace App\Services;

use App\Support\BioskopRole;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class MilestoneService
{
    /**
     * Milestone 1: Audit skema 7 tabel ERD, relasi PK/FK, indeks, routines, triggers, dan events.
     *
     * @return array<string, mixed>
     */
    public function getSchemaAudit(ConnectionInterface $db): array
    {
        $dbName = (string) ($db->selectOne('SELECT DATABASE() AS d')->d ?? 'project_bioskop');

        $tables = $db->select(
            'SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_ROWS
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ?
             ORDER BY TABLE_TYPE, TABLE_NAME',
            [$dbName]
        );

        $foreignKeys = $db->select(
            'SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY TABLE_NAME, COLUMN_NAME',
            [$dbName]
        );

        $indexes = $db->select(
            "SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ', ') AS columns,
                    CASE WHEN NON_UNIQUE = 0 THEN 'UNIQUE/PK' ELSE 'INDEX' END AS index_type
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = ?
             GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
             ORDER BY TABLE_NAME, INDEX_NAME",
            [$dbName]
        );

        $routines = $db->select(
            'SELECT ROUTINE_NAME, ROUTINE_TYPE, DATA_TYPE
             FROM information_schema.ROUTINES
             WHERE ROUTINE_SCHEMA = ?
             ORDER BY ROUTINE_TYPE, ROUTINE_NAME',
            [$dbName]
        );

        $triggers = $db->select(
            'SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_TIMING
             FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = ?
             ORDER BY EVENT_OBJECT_TABLE, ACTION_TIMING, EVENT_MANIPULATION',
            [$dbName]
        );

        $events = $db->select(
            'SELECT EVENT_NAME, STATUS, INTERVAL_VALUE, INTERVAL_FIELD
             FROM information_schema.EVENTS
             WHERE EVENT_SCHEMA = ?',
            [$dbName]
        );

        return [
            'database' => $dbName,
            'tables' => $tables,
            'foreign_keys' => $foreignKeys,
            'indexes' => $indexes,
            'routines' => $routines,
            'triggers' => $triggers,
            'events' => $events,
        ];
    }

    /**
     * Milestone 2: Query JOIN multi-tabel, CTE (WITH ... AS), Subquery, dan 3 View secara LIVE.
     *
     * @return array<string, mixed>
     */
    public function getAnalytics(ConnectionInterface $db): array
    {
        $topPelangganCte = $db->select(
            'WITH belanja_pelanggan AS (
                SELECT
                    p.id_pelanggan,
                    p.nama,
                    p.email,
                    COUNT(ps.id_pesanan) AS jumlah_pesanan,
                    COALESCE(SUM(fn_total_tiket(ps.id_pesanan)), 0) AS total_tiket,
                    COALESCE(SUM(fn_total_makanan(ps.id_pesanan)), 0) AS total_makanan,
                    COALESCE(SUM(fn_total_bayar(ps.id_pesanan)), 0) AS total_belanja
                FROM pelanggan p
                LEFT JOIN pesanan ps ON ps.id_pelanggan = p.id_pelanggan AND ps.status_bayar <> "Dibatalkan"
                GROUP BY p.id_pelanggan, p.nama, p.email
            )
            SELECT *, DENSE_RANK() OVER (ORDER BY total_belanja DESC) AS peringkat
            FROM belanja_pelanggan
            ORDER BY total_belanja DESC, jumlah_pesanan DESC, id_pelanggan ASC
            LIMIT 10'
        );

        $topFilmCte = $db->select(
            'WITH penjualan_film AS (
                SELECT
                    m.id_movie,
                    m.judul,
                    m.genre,
                    COUNT(t.id_tiket) AS tiket_terjual,
                    COALESCE(SUM(j.harga_tiket), 0) AS omzet_tiket
                FROM movie m
                LEFT JOIN jadwal_tayang j ON j.id_movie = m.id_movie
                LEFT JOIN tiket t ON t.id_jadwal = j.id_jadwal
                GROUP BY m.id_movie, m.judul, m.genre
            )
            SELECT *, DENSE_RANK() OVER (ORDER BY tiket_terjual DESC, omzet_tiket DESC) AS peringkat
            FROM penjualan_film
            ORDER BY tiket_terjual DESC, omzet_tiket DESC, id_movie ASC
            LIMIT 10'
        );

        $topMakananCte = $db->select(
            'WITH penjualan_fnb AS (
                SELECT
                    mm.id_makanan,
                    mm.nama,
                    mm.kategori,
                    mm.harga,
                    mm.stok,
                    COALESCE(SUM(d.jumlah), 0) AS porsi_terjual,
                    COALESCE(SUM(d.jumlah * mm.harga), 0) AS omzet_fnb
                FROM makanan_minuman mm
                LEFT JOIN detail_pesanan_makanan d ON d.id_makanan = mm.id_makanan
                GROUP BY mm.id_makanan, mm.nama, mm.kategori, mm.harga, mm.stok
            )
            SELECT *, DENSE_RANK() OVER (ORDER BY porsi_terjual DESC, omzet_fnb DESC) AS peringkat
            FROM penjualan_fnb
            ORDER BY porsi_terjual DESC, omzet_fnb DESC, id_makanan ASC
            LIMIT 10'
        );

        $viewLaporanPenjualan = $db->select('SELECT * FROM v_laporan_penjualan ORDER BY tanggal DESC LIMIT 14');
        $viewStokKritis = $db->select('SELECT * FROM v_stok_kritis ORDER BY sisa_stok ASC LIMIT 20');
        $viewRekapPesanan = $db->select('SELECT * FROM v_rekap_pesanan_bioskop ORDER BY id_pesanan DESC LIMIT 15');

        return [
            'top_pelanggan_cte' => $topPelangganCte,
            'top_film_cte' => $topFilmCte,
            'top_makanan_cte' => $topMakananCte,
            'view_laporan_penjualan' => $viewLaporanPenjualan,
            'view_stok_kritis' => $viewStokKritis,
            'view_rekap_pesanan' => $viewRekapPesanan,
        ];
    }

    /**
     * Milestone 3: Pengujian waktu eksekusi query sebelum vs sesudah indexing (bounded 10..500).
     *
     * @return array<string, mixed>
     */
    public function runIndexBenchmark(ConnectionInterface $db, ?string $targetKey = null, int $iterations = 150): array
    {
        $iterations = max(10, min(500, $iterations));

        $sampleMovie = (string) ($db->table('movie')->value('judul') ?? 'Dune: Part Two');
        $sampleFnb = (string) ($db->table('makanan_minuman')->value('nama') ?? 'Caramel Popcorn Large');
        $sampleCust = (string) ($db->table('pelanggan')->value('nama') ?? 'Budi Santoso');

        $cases = [
            'movie_judul' => [
                'label' => 'Pencarian Film (idx_movie_judul)',
                'table' => 'movie',
                'index' => 'idx_movie_judul',
                'sql_no_idx' => 'SELECT id_movie, judul FROM movie IGNORE INDEX (idx_movie_judul) WHERE judul = ?',
                'sql_with_idx' => 'SELECT id_movie, judul FROM movie FORCE INDEX (idx_movie_judul) WHERE judul = ?',
                'bindings' => [$sampleMovie],
            ],
            'makanan_nama' => [
                'label' => 'Pencarian Menu F&B (idx_makanan_nama)',
                'table' => 'makanan_minuman',
                'index' => 'idx_makanan_nama',
                'sql_no_idx' => 'SELECT id_makanan, nama FROM makanan_minuman IGNORE INDEX (idx_makanan_nama) WHERE nama = ?',
                'sql_with_idx' => 'SELECT id_makanan, nama FROM makanan_minuman FORCE INDEX (idx_makanan_nama) WHERE nama = ?',
                'bindings' => [$sampleFnb],
            ],
            'pelanggan_nama' => [
                'label' => 'Pencarian Pelanggan (idx_pelanggan_nama)',
                'table' => 'pelanggan',
                'index' => 'idx_pelanggan_nama',
                'sql_no_idx' => 'SELECT id_pelanggan, nama FROM pelanggan IGNORE INDEX (idx_pelanggan_nama) WHERE nama = ?',
                'sql_with_idx' => 'SELECT id_pelanggan, nama FROM pelanggan FORCE INDEX (idx_pelanggan_nama) WHERE nama = ?',
                'bindings' => [$sampleCust],
            ],
            'pesanan_tanggal' => [
                'label' => 'Filter Tanggal Pesanan (idx_pesanan_tanggal)',
                'table' => 'pesanan',
                'index' => 'idx_pesanan_tanggal',
                'sql_no_idx' => 'SELECT id_pesanan, tanggal_pesan FROM pesanan IGNORE INDEX (idx_pesanan_tanggal) WHERE tanggal_pesan >= ?',
                'sql_with_idx' => 'SELECT id_pesanan, tanggal_pesan FROM pesanan FORCE INDEX (idx_pesanan_tanggal) WHERE tanggal_pesan >= ?',
                'bindings' => [now()->subDays(7)->toDateTimeString()],
            ],
        ];

        $selected = ($targetKey && isset($cases[$targetKey])) ? [$targetKey => $cases[$targetKey]] : $cases;
        $results = [];

        foreach ($selected as $key => $case) {
            $explainBefore = $db->select('EXPLAIN ' . $case['sql_no_idx'], $case['bindings']);
            $explainAfter = $db->select('EXPLAIN ' . $case['sql_with_idx'], $case['bindings']);

            $t0 = hrtime(true);
            for ($i = 0; $i < $iterations; $i++) {
                $db->select($case['sql_no_idx'], $case['bindings']);
            }
            $beforeMs = round((hrtime(true) - $t0) / 1_000_000, 3);

            $t1 = hrtime(true);
            for ($i = 0; $i < $iterations; $i++) {
                $db->select($case['sql_with_idx'], $case['bindings']);
            }
            $afterMs = round((hrtime(true) - $t1) / 1_000_000, 3);

            $results[$key] = [
                'key' => $key,
                'label' => $case['label'],
                'table' => $case['table'],
                'index' => $case['index'],
                'iterations' => $iterations,
                'before_ms' => $beforeMs,
                'after_ms' => $afterMs,
                'speedup_x' => $afterMs > 0 ? round($beforeMs / $afterMs, 2) : 1.0,
                'explain_before' => $explainBefore[0] ?? null,
                'explain_after' => $explainAfter[0] ?? null,
            ];
        }

        return [
            'iterations' => $iterations,
            'results' => $results,
        ];
    }

    /**
     * Milestone 4: Demonstrasi Deadlock & Consistent Lock Ordering pada tabel ERD (makanan_minuman).
     *
     * @return array<string, mixed>
     */
    public function simulateDeadlock(): array
    {
        $ids = DB::table('makanan_minuman')->orderBy('id_makanan')->limit(2)->pluck('id_makanan')->all();
        if (count($ids) < 2) {
            return [
                'deadlock_detected' => false,
                'resolved' => false,
                'duration_ms' => 0,
                'detail' => 'Minimal diperlukan 2 baris pada makanan_minuman untuk simulasi lock conflict.',
            ];
        }

        $idA = (int) $ids[0];
        $idB = (int) $ids[1];
        $t0 = hrtime(true);
        $deadlockDetected = false;
        $resolved = false;
        $message = '';

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            config('database.connections.mysql.host', '127.0.0.1'),
            config('database.connections.mysql.port', '3306'),
            config('database.connections.mysql.database', 'project_bioskop')
        );
        $user = (string) config('database.connections.mysql.username', 'root');
        $pass = (string) config('database.connections.mysql.password', '');

        try {
            $pdoA = new \PDO($dsn, $user, $pass, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $pdoB = new \PDO($dsn, $user, $pass, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);

            $pdoA->exec('SET innodb_lock_wait_timeout = 2');
            $pdoB->exec('SET innodb_lock_wait_timeout = 2');

            $pdoA->beginTransaction();
            $pdoB->beginTransaction();

            $pdoA->exec("SELECT id_makanan FROM makanan_minuman WHERE id_makanan = {$idA} FOR UPDATE");
            $pdoB->exec("SELECT id_makanan FROM makanan_minuman WHERE id_makanan = {$idB} FOR UPDATE");

            try {
                $pdoB->exec("UPDATE makanan_minuman SET stok = stok WHERE id_makanan = {$idA}");
            } catch (Throwable $e) {
                $deadlockDetected = true;
                $message = $e->getMessage();
                $pdoB->rollBack();
            }

            $pdoA->rollBack();

            // Penyelesaian: Consistent Lock Ordering (ORDER BY id_makanan ASC FOR UPDATE)
            $pdoA->beginTransaction();
            $pdoA->exec("SELECT id_makanan FROM makanan_minuman WHERE id_makanan IN ({$idA}, {$idB}) ORDER BY id_makanan ASC FOR UPDATE");
            $pdoA->exec("UPDATE makanan_minuman SET stok = stok WHERE id_makanan IN ({$idA}, {$idB})");
            $pdoA->commit();
            $resolved = true;
        } catch (Throwable $e) {
            $message = $e->getMessage();
        }

        return [
            'deadlock_detected' => $deadlockDetected,
            'resolved' => $resolved,
            'duration_ms' => round((hrtime(true) - $t0) / 1_000_000, 3),
            'detail' => ($deadlockDetected ? 'Lock conflict terdeteksi (' . $message . '). ' : '') . 'Diselesaikan dengan consistent lock ordering (ORDER BY id_makanan ASC FOR UPDATE).',
        ];
    }

    /**
     * Milestone 4: Jalankan logika Event evt_batalkan_pesanan_pending secara manual.
     *
     * @return array<string, mixed>
     */
    public function runPendingCleanupEvent(): array
    {
        $t0 = hrtime(true);
        $affected = DB::transaction(function () {
            $expiredIds = DB::table('pesanan')
                ->where('status_bayar', 'Pending')
                ->where('tanggal_pesan', '<', now()->subDay())
                ->pluck('id_pesanan')
                ->all();

            foreach ($expiredIds as $id) {
                DB::statement('CALL sp_batalkan_pesanan(?)', [(int) $id]);
            }

            return count($expiredIds);
        });

        return [
            'message' => "Event evt_batalkan_pesanan_pending dijalankan: {$affected} pesanan Pending (> 24 jam) dibatalkan & stok dipulihkan.",
            'duration_ms' => round((hrtime(true) - $t0) / 1_000_000, 3),
        ];
    }

    /**
     * Milestone 4: Audit 2 peran MySQL (kasir_bioskop & pembeli_bioskop).
     *
     * @return array<string, mixed>
     */
    public function getTwoRoleGrantsAudit(): array
    {
        return [
            'kasir' => BioskopRole::liveStatus('kasir', true),
            'pembeli' => BioskopRole::liveStatus('pembeli', true),
        ];
    }
}
