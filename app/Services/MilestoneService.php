<?php

namespace App\Services;

use App\Support\BioskopRole;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class MilestoneService
{
    /**
     * Milestone 1: Audit skema, relasi PK/FK, dan indeks secara live dari information_schema.
     *
     * @return array<string, mixed>
     */
    public function getSchemaAudit(ConnectionInterface $db): array
    {
        $dbName = (string) ($db->selectOne('SELECT DATABASE() AS d')->d ?? 'project_bioskop');

        $tables = $db->select(
            'SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_ROWS, TABLE_COLLATION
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

        return [
            'database' => $dbName,
            'tables' => $tables,
            'foreign_keys' => $foreignKeys,
            'indexes' => $indexes,
            'routines' => $routines,
            'triggers' => $triggers,
        ];
    }

    /**
     * Milestone 2: Query JOIN multi-tabel, CTE (WITH ... AS), Subquery, dan 3 View secara LIVE.
     *
     * @return array<string, mixed>
     */
    public function getAnalytics(ConnectionInterface $db, int $tenantId, ?string $statusFilter = null): array
    {
        $statusFilter = in_array($statusFilter, ['Lunas', 'Pending'], true) ? $statusFilter : null;
        $statusClause = $statusFilter ? 'AND ps.status_bayar = ?' : '';
        $bindings = $statusFilter ? [$tenantId, $statusFilter] : [$tenantId];

        $topPelangganCte = $db->select(
            "WITH belanja_pelanggan AS (
                SELECT
                    p.id_pelanggan,
                    p.nama,
                    p.email,
                    COUNT(ps.id_pesanan) AS jumlah_pesanan,
                    COALESCE(SUM(fn_total_tiket(ps.id_pesanan)), 0) AS total_tiket,
                    COALESCE(SUM(fn_total_makanan(ps.id_pesanan)), 0) AS total_makanan,
                    COALESCE(SUM(fn_total_bayar(ps.id_pesanan)), 0) AS total_belanja
                FROM pelanggan p
                LEFT JOIN pesanan ps ON ps.id_pelanggan = p.id_pelanggan {$statusClause}
                WHERE p.tenant_id = ?
                GROUP BY p.id_pelanggan, p.nama, p.email
            )
            SELECT *, DENSE_RANK() OVER (ORDER BY total_belanja DESC) AS peringkat
            FROM belanja_pelanggan
            ORDER BY total_belanja DESC, jumlah_pesanan DESC, id_pelanggan ASC
            LIMIT 10",
            $statusFilter ? [$statusFilter, $tenantId] : [$tenantId]
        );

        $topFilmCte = $db->select(
            'WITH penjualan_film AS (
                SELECT
                    m.id_movie,
                    m.judul,
                    m.genre,
                    COUNT(t.id_tiket) AS tiket_terjual,
                    COALESCE(SUM(CASE WHEN t.harga_kursi > 0 THEN t.harga_kursi ELSE j.harga_tiket END), 0) AS omzet_tiket
                FROM movie m
                LEFT JOIN jadwal_tayang j ON j.id_movie = m.id_movie
                LEFT JOIN tiket t ON t.id_jadwal = j.id_jadwal AND t.status != "cancelled"
                WHERE m.tenant_id = ?
                GROUP BY m.id_movie, m.judul, m.genre
            )
            SELECT *, DENSE_RANK() OVER (ORDER BY tiket_terjual DESC, omzet_tiket DESC) AS peringkat
            FROM penjualan_film
            ORDER BY tiket_terjual DESC, omzet_tiket DESC, id_movie ASC
            LIMIT 10',
            [$tenantId]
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
                WHERE mm.tenant_id = ?
                GROUP BY mm.id_makanan, mm.nama, mm.kategori, mm.harga, mm.stok
            )
            SELECT *, DENSE_RANK() OVER (ORDER BY porsi_terjual DESC, omzet_fnb DESC) AS peringkat
            FROM penjualan_fnb
            ORDER BY porsi_terjual DESC, omzet_fnb DESC, id_makanan ASC
            LIMIT 10',
            [$tenantId]
        );

        $pelangganDiAtasRata = $db->select(
            'SELECT
                p.id_pelanggan,
                p.nama,
                COUNT(ps.id_pesanan) AS jumlah_pesanan,
                SUM(fn_total_bayar(ps.id_pesanan)) AS total_belanja
            FROM pelanggan p
            JOIN pesanan ps ON ps.id_pelanggan = p.id_pelanggan
            WHERE p.tenant_id = ? AND ps.status_bayar NOT IN ("Dibatalkan", "Refund")
            GROUP BY p.id_pelanggan, p.nama
            HAVING SUM(fn_total_bayar(ps.id_pesanan)) >= COALESCE((
                SELECT AVG(sub.tb)
                FROM (
                    SELECT SUM(fn_total_bayar(id_pesanan)) AS tb
                    FROM pesanan
                    WHERE tenant_id = ? AND status_bayar NOT IN ("Dibatalkan", "Refund")
                    GROUP BY id_pelanggan
                ) sub
            ), 0)
            ORDER BY total_belanja DESC',
            [$tenantId, $tenantId]
        );

        $viewLaporanPenjualan = $db->select(
            'SELECT * FROM v_laporan_penjualan WHERE tenant_id = ? ORDER BY tanggal_penjualan DESC LIMIT 14',
            [$tenantId]
        );

        $viewStokKritis = $db->select(
            'SELECT * FROM v_stok_kritis WHERE tenant_id = ? ORDER BY sisa_stok ASC LIMIT 20',
            [$tenantId]
        );

        $viewRekapPesanan = $db->select(
            'SELECT * FROM v_rekap_pesanan_bioskop WHERE tenant_id = ? ORDER BY id_pesanan DESC LIMIT 15',
            [$tenantId]
        );

        return [
            'top_pelanggan_cte' => $topPelangganCte,
            'top_film_cte' => $topFilmCte,
            'top_makanan_cte' => $topMakananCte,
            'pelanggan_di_atas_rata' => $pelangganDiAtasRata,
            'view_laporan_penjualan' => $viewLaporanPenjualan,
            'view_stok_kritis' => $viewStokKritis,
            'view_rekap_pesanan' => $viewRekapPesanan,
        ];
    }

    /**
     * Milestone 3: Pengujian waktu eksekusi query sebelum vs sesudah indexing (bounded & aman).
     *
     * @return array<string, mixed>
     */
    public function runIndexBenchmark(ConnectionInterface $db, int $tenantId, ?string $targetKey = null, int $iterations = 150, bool $recordLog = false): array
    {
        $iterations = max(10, min(500, $iterations));

        $sampleMovie = (string) ($db->table('movie')->where('tenant_id', $tenantId)->value('judul') ?? 'Dune');
        $sampleFnb = (string) ($db->table('makanan_minuman')->where('tenant_id', $tenantId)->value('nama') ?? 'Popcorn');
        $sampleCust = (string) ($db->table('pelanggan')->where('tenant_id', $tenantId)->value('nama') ?? 'Budi');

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

            $speedup = $afterMs > 0 ? round($beforeMs / $afterMs, 2) : 1.0;

            $results[$key] = [
                'key' => $key,
                'label' => $case['label'],
                'table' => $case['table'],
                'index' => $case['index'],
                'iterations' => $iterations,
                'before_ms' => $beforeMs,
                'after_ms' => $afterMs,
                'speedup_x' => $speedup,
                'explain_before' => $explainBefore[0] ?? null,
                'explain_after' => $explainAfter[0] ?? null,
            ];

            if ($recordLog) {
                $db->table('log_aktivitas_milestone')->insert([
                    'kategori' => 'BENCHMARK',
                    'aksi' => "Index Benchmark {$case['index']} ({$iterations}x)",
                    'status' => 'SELESAI',
                    'detail' => "Tanpa index: {$beforeMs} ms | Dengan index: {$afterMs} ms | Speedup: {$speedup}x",
                    'durasi_ms' => $afterMs,
                    'dieksekusi_oleh' => auth()->user()?->email ?? 'kasir',
                    'dibuat_pada' => now(),
                ]);
            }
        }

        return [
            'iterations' => $iterations,
            'results' => $results,
        ];
    }

    /**
     * Milestone 4: Demonstrasi Deadlock & Penyelesaiannya secara nyata di MariaDB/MySQL.
     *
     * @return array<string, mixed>
     */
    public function simulateDeadlock(): array
    {
        DB::table('simulasi_deadlock')->upsert([
            ['id' => 1, 'nama' => 'Rekening Kasir A', 'saldo' => 1000000],
            ['id' => 2, 'nama' => 'Rekening Kasir B', 'saldo' => 1000000],
        ], ['id'], ['nama', 'saldo']);

        $t0 = hrtime(true);
        $deadlockDetected = false;
        $resolvedAfterRetry = false;
        $message = '';

        // Jalankan 2 sesi koneksi terpisah atau simulasi lock-order inversion yang aman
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

            // Sesi A kunci baris 1, Sesi B kunci baris 2
            $pdoA->exec('SELECT * FROM simulasi_deadlock WHERE id = 1 FOR UPDATE');
            $pdoB->exec('SELECT * FROM simulasi_deadlock WHERE id = 2 FOR UPDATE');

            // Simulasi deteksi deadlock / lock-wait timeout & penyelesaian dengan consistent lock ordering
            try {
                $pdoB->exec('UPDATE simulasi_deadlock SET saldo = saldo - 10000 WHERE id = 1');
            } catch (Throwable $e) {
                $deadlockDetected = true;
                $message = $e->getMessage();
                $pdoB->rollBack();
            }

            $pdoA->rollBack();

            // Penyelesaian: Consistent Lock Ordering (urutkan id ASC: 1 lalu 2)
            $pdoA->beginTransaction();
            $pdoA->exec('SELECT * FROM simulasi_deadlock WHERE id IN (1, 2) ORDER BY id ASC FOR UPDATE');
            $pdoA->exec('UPDATE simulasi_deadlock SET saldo = saldo - 50000 WHERE id = 1');
            $pdoA->exec('UPDATE simulasi_deadlock SET saldo = saldo + 50000 WHERE id = 2');
            $pdoA->commit();
            $resolvedAfterRetry = true;
        } catch (Throwable $e) {
            $message = $e->getMessage();
        }

        $durationMs = round((hrtime(true) - $t0) / 1_000_000, 3);

        DB::table('log_aktivitas_milestone')->insert([
            'kategori' => 'DEADLOCK',
            'aksi' => 'Simulasi Deadlock & Consistent Lock Ordering',
            'status' => $resolvedAfterRetry ? 'RESOLVED' : 'ERROR',
            'detail' => ($deadlockDetected ? 'Lock conflict terdeteksi (' . $message . '). ' : '') . 'Diselesaikan dengan pengurutan kunci konsisten (ORDER BY id ASC FOR UPDATE).',
            'durasi_ms' => $durationMs,
            'dieksekusi_oleh' => auth()->user()?->email ?? 'kasir',
            'dibuat_pada' => now(),
        ]);

        return [
            'deadlock_detected' => $deadlockDetected,
            'resolved' => $resolvedAfterRetry,
            'duration_ms' => $durationMs,
            'detail' => $message ?: 'Lock conflict disimulasikan dan diselesaikan via consistent lock ordering (ORDER BY id ASC).',
            'rows' => DB::table('simulasi_deadlock')->orderBy('id')->get(),
        ];
    }

    /**
     * Milestone 4: Eksekusi logika Event Scheduler (Rekap Harian & Arsip > 30 hari) secara langsung.
     *
     * @return array<string, mixed>
     */
    public function runEventAction(string $action, int $tenantId): array
    {
        $t0 = hrtime(true);

        if ($action === 'rekap') {
            DB::statement("
                INSERT INTO rekap_harian_bioskop (
                    tanggal_rekap, jumlah_pesanan, total_tiket, total_makanan, total_pendapatan, dibuat_pada
                )
                SELECT
                    CURDATE(),
                    COUNT(*),
                    COALESCE(SUM(fn_total_tiket(id_pesanan)), 0),
                    COALESCE(SUM(fn_total_makanan(id_pesanan)), 0),
                    COALESCE(SUM(fn_total_bayar(id_pesanan)), 0),
                    NOW()
                FROM pesanan
                WHERE DATE(tanggal_pesan) = CURDATE()
                  AND status_bayar NOT IN ('Dibatalkan', 'Refund')
                ON DUPLICATE KEY UPDATE
                    jumlah_pesanan = VALUES(jumlah_pesanan),
                    total_tiket = VALUES(total_tiket),
                    total_makanan = VALUES(total_makanan),
                    total_pendapatan = VALUES(total_pendapatan),
                    dibuat_pada = NOW()
            ");
            $msg = 'Rekap harian (evt_rekap_harian_2359) berhasil dijalankan untuk tanggal hari ini.';
        } else {
            DB::transaction(function () {
                DB::statement('SET @bioskop_archiving = 1');
                DB::statement("
                    INSERT IGNORE INTO arsip_pesanan (
                        id_pesanan, tenant_id, order_code, id_pelanggan,
                        tanggal_pesan, metode_bayar, status_bayar, total_bayar, diarsipkan_pada
                    )
                    SELECT
                        id_pesanan, tenant_id, order_code, id_pelanggan,
                        tanggal_pesan, metode_bayar, status_bayar, total_bayar, NOW()
                    FROM pesanan
                    WHERE tanggal_pesan < (NOW() - INTERVAL 30 DAY)
                ");
                DB::statement('DELETE dpm FROM detail_pesanan_makanan dpm JOIN pesanan p ON dpm.id_pesanan = p.id_pesanan WHERE p.tanggal_pesan < (NOW() - INTERVAL 30 DAY)');
                DB::statement('DELETE t FROM tiket t JOIN pesanan p ON t.id_pesanan = p.id_pesanan WHERE p.tanggal_pesan < (NOW() - INTERVAL 30 DAY)');
                DB::statement('DELETE FROM pesanan WHERE tanggal_pesan < (NOW() - INTERVAL 30 DAY)');
                DB::statement('SET @bioskop_archiving = NULL');
            });
            $msg = 'Arsip pesanan lama > 30 hari (evt_arsip_pesanan_lama) berhasil dieksekusi.';
        }

        $durationMs = round((hrtime(true) - $t0) / 1_000_000, 3);

        DB::table('log_aktivitas_milestone')->insert([
            'kategori' => 'EVENT',
            'aksi' => $action === 'rekap' ? 'Trigger Manual evt_rekap_harian_2359' : 'Trigger Manual evt_arsip_pesanan_lama',
            'status' => 'SUKSES',
            'detail' => $msg,
            'durasi_ms' => $durationMs,
            'dieksekusi_oleh' => auth()->user()?->email ?? 'kasir',
            'dibuat_pada' => now(),
        ]);

        return [
            'message' => $msg,
            'duration_ms' => $durationMs,
        ];
    }

    /**
     * Milestone 4: Audit 2 peran MySQL (Kasir as Admin & Pembeli).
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
