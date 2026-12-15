<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = str_replace('`', '``', DB::connection()->getDatabaseName());
        $pdo = DB::connection()->getPdo();

        $kasirUser = (string) config('database.connections.mysql_kasir.username', 'kasir_bioskop');
        $kasirPass = (string) config('database.connections.mysql_kasir.password', 'KasirPass123!');

        $pembeliUser = (string) config('database.connections.mysql_pembeli.username', 'pembeli_bioskop');
        $pembeliPass = (string) config('database.connections.mysql_pembeli.password', 'PembeliPass123!');

        // Bersihkan akun lama (termasuk legacy admin/viewer) agar tepat 2 peran
        foreach (['admin_bioskop', 'viewer_bioskop', $kasirUser, $pembeliUser] as $u) {
            $q = $pdo->quote($u);
            DB::unprepared("DROP USER IF EXISTS {$q}@'%'");
            DB::unprepared("DROP USER IF EXISTS {$q}@'localhost'");
        }

        $qKasir = $pdo->quote($kasirUser);
        $qPembeli = $pdo->quote($pembeliUser);

        DB::unprepared("CREATE USER {$qKasir}@'%' IDENTIFIED BY " . $pdo->quote($kasirPass));
        DB::unprepared("CREATE USER {$qKasir}@'localhost' IDENTIFIED BY " . $pdo->quote($kasirPass));

        DB::unprepared("CREATE USER {$qPembeli}@'%' IDENTIFIED BY " . $pdo->quote($pembeliPass));
        DB::unprepared("CREATE USER {$qPembeli}@'localhost' IDENTIFIED BY " . $pdo->quote($pembeliPass));

        // 1. Kasir (as Admin): Hak akses penuh pada seluruh database tenant
        DB::unprepared("GRANT ALL PRIVILEGES ON `{$db}`.* TO {$qKasir}@'%', {$qKasir}@'localhost'");

        // 2. Pembeli: Hak terbatas (SELECT katalog & pesanan, INSERT transaksi, EXECUTE fungsi/SP pemesanan)
        DB::unprepared("GRANT SELECT ON `{$db}`.* TO {$qPembeli}@'%', {$qPembeli}@'localhost'");
        foreach (['pesanan', 'tiket', 'detail_pesanan_makanan', 'seat_locks', 'payments', 'pelanggan'] as $tbl) {
            DB::unprepared("GRANT INSERT, UPDATE ON `{$db}`.`{$tbl}` TO {$qPembeli}@'%', {$qPembeli}@'localhost'");
        }
        DB::unprepared("GRANT DELETE ON `{$db}`.`seat_locks` TO {$qPembeli}@'%', {$qPembeli}@'localhost'");

        foreach (['fn_total_tiket', 'fn_total_makanan', 'fn_total_bayar', 'fn_okupansi_jadwal'] as $fn) {
            DB::unprepared("GRANT EXECUTE ON FUNCTION `{$db}`.`{$fn}` TO {$qPembeli}@'%', {$qPembeli}@'localhost'");
        }
        foreach (['sp_buat_pesanan', 'sp_pesan_tiket', 'sp_tambah_makanan', 'sp_selesaikan_pesanan'] as $sp) {
            DB::unprepared("GRANT EXECUTE ON PROCEDURE `{$db}`.`{$sp}` TO {$qPembeli}@'%', {$qPembeli}@'localhost'");
        }

        // Contoh REVOKE eksplisit: pastikan Pembeli tidak punya hak DELETE di tabel transaksi/master
        DB::unprepared("REVOKE DELETE ON `{$db}`.`pesanan` FROM {$qPembeli}@'%', {$qPembeli}@'localhost'");

        DB::unprepared('FLUSH PRIVILEGES');
    }

    public function down(): void
    {
        $pdo = DB::connection()->getPdo();
        foreach (['kasir_bioskop', 'pembeli_bioskop'] as $u) {
            $q = $pdo->quote($u);
            DB::unprepared("DROP USER IF EXISTS {$q}@'%'");
            DB::unprepared("DROP USER IF EXISTS {$q}@'localhost'");
        }
        DB::unprepared('FLUSH PRIVILEGES');
    }
};
