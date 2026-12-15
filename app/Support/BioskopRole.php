<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class BioskopRole
{
    public const SESSION_KEY = 'bioskop_active_role';

    /** @var array<string, array<string, mixed>> */
    private static array $liveCache = [];

    /**
     * Metadata 2 peran MySQL pada satu database terpadu project_bioskop:
     * 1. kasir (Kasir sebagai Admin)
     * 2. pembeli (Pembeli / Pelanggan)
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'kasir' => [
                'key' => 'kasir',
                'label' => 'Kasir (Admin)',
                'title' => 'Kasir sebagai Admin',
                'mode_title' => 'Workspace Kasir & Administrasi',
                'mysql_user' => (string) config('database.connections.mysql_kasir.username', 'kasir_bioskop'),
                'connection' => 'mysql_kasir',
                'description' => 'Akses penuh 1-Halaman Dashboard 3 Konteks: POS Kasir (SP/Function/Trigger), CRUD Manajerial, Pengujian Milestone 1-4, Laporan & Manajemen Tenant.',
            ],
            'pembeli' => [
                'key' => 'pembeli',
                'label' => 'Pembeli',
                'title' => 'Pembeli / Pelanggan',
                'mode_title' => 'Portal Pemesanan Mandiri',
                'mysql_user' => (string) config('database.connections.mysql_pembeli.username', 'pembeli_bioskop'),
                'connection' => 'mysql_pembeli',
                'description' => 'Portal pelanggan: jelajah film & jadwal, pilih kursi interaktif (temporary seat lock), bundling F&B, checkout, dan riwayat e-tiket pribadi.',
            ],
        ];
    }

    public static function isValid(?string $role): bool
    {
        return $role !== null && array_key_exists($role, self::all());
    }

    public static function current(): string
    {
        if (auth()->check()) {
            $userRole = auth()->user()->role ?? 'pembeli';
            if (self::isValid($userRole)) {
                return $userRole;
            }
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return 'kasir';
        }

        $sessionRole = session()->get(self::SESSION_KEY);
        if (self::isValid($sessionRole)) {
            return $sessionRole;
        }

        return 'kasir';
    }

    public static function meta(?string $role = null): array
    {
        $roles = self::all();
        $key = self::isValid($role) ? $role : self::current();

        return $roles[$key];
    }

    public static function connection(?string $role = null): string
    {
        return (string) self::meta($role)['connection'];
    }

    public static function db(?string $role = null): ConnectionInterface
    {
        return DB::connection(self::connection($role));
    }

    /**
     * Membaca hak akses AKTUAL langsung dari MySQL (SHOW GRANTS FOR CURRENT_USER()).
     */
    public static function liveStatus(?string $role = null, bool $fresh = false): array
    {
        $meta = self::meta($role);
        $key = (string) $meta['key'];

        if (! $fresh && isset(self::$liveCache[$key])) {
            return self::$liveCache[$key];
        }

        $status = [
            'meta' => $meta,
            'connected' => false,
            'current_user' => '-',
            'database' => (string) config('database.connections.mysql.database', 'project_bioskop'),
            'grants' => [],
            'granted_functions' => [],
            'granted_procedures' => [],
            'privileges' => [
                'all' => false,
                'select' => false,
                'insert' => false,
                'update' => false,
                'delete' => false,
                'exec_function' => false,
                'exec_procedure' => false,
            ],
            'error' => null,
        ];

        try {
            $conn = self::db($key);
            $info = $conn->selectOne('SELECT CURRENT_USER() AS cur_user, DATABASE() AS cur_db');
            $status['connected'] = true;
            $status['current_user'] = (string) ($info->cur_user ?? '-');
            $status['database'] = (string) ($info->cur_db ?? $status['database']);

            $rawGrants = [];
            foreach ($conn->select('SHOW GRANTS FOR CURRENT_USER()') as $row) {
                $vals = array_values((array) $row);
                if (isset($vals[0])) {
                    $rawGrants[] = (string) $vals[0];
                }
            }

            $status['grants'] = array_map([self::class, 'sanitizeGrant'], $rawGrants);
            $parsed = self::parseGrants($rawGrants, $status['database']);
            $status['privileges'] = $parsed['privileges'];
            $status['granted_functions'] = $parsed['functions'];
            $status['granted_procedures'] = $parsed['procedures'];
        } catch (Throwable $e) {
            $status['error'] = $e->getMessage();
        }

        self::$liveCache[$key] = $status;

        return $status;
    }

    public static function parseGrants(array $grants, string $dbName): array
    {
        $privs = [
            'all' => false,
            'select' => false,
            'insert' => false,
            'update' => false,
            'delete' => false,
            'exec_function' => false,
            'exec_procedure' => false,
        ];
        $functions = [];
        $procedures = [];

        $escapedDb = preg_quote($dbName, '/');

        foreach ($grants as $line) {
            if (preg_match('/^GRANT\s+(.+?)\s+ON\s+(?:`?' . $escapedDb . '`?|\*)\.\*\s+TO\s+/i', $line, $m)) {
                $tokens = array_map(static fn (string $t): string => strtoupper(trim($t)), explode(',', $m[1]));

                if (in_array('ALL PRIVILEGES', $tokens, true) || in_array('ALL', $tokens, true)) {
                    $privs = array_fill_keys(array_keys($privs), true);
                    $functions = ['fn_total_tiket', 'fn_total_makanan', 'fn_total_bayar', 'fn_okupansi_jadwal'];
                    $procedures = ['sp_buat_pesanan', 'sp_pesan_tiket', 'sp_tambah_makanan', 'sp_selesaikan_pesanan'];
                } else {
                    if (in_array('SELECT', $tokens, true)) {
                        $privs['select'] = true;
                    }
                    if (in_array('INSERT', $tokens, true)) {
                        $privs['insert'] = true;
                    }
                    if (in_array('UPDATE', $tokens, true)) {
                        $privs['update'] = true;
                    }
                    if (in_array('DELETE', $tokens, true)) {
                        $privs['delete'] = true;
                    }
                }
            }

            if (preg_match('/^GRANT\s+(?:.+?\s+)?ON\s+`?' . $escapedDb . '`?\.`?([a-zA-Z0-9_]+)`?\s+TO\s+/i', $line, $m)) {
                if (stripos($line, 'INSERT') !== false) {
                    $privs['insert'] = true;
                }
                if (stripos($line, 'UPDATE') !== false) {
                    $privs['update'] = true;
                }
                if (stripos($line, 'DELETE') !== false) {
                    $privs['delete'] = true;
                }
            }

            if (preg_match('/^GRANT\s+EXECUTE\s+ON\s+FUNCTION\s+`?' . $escapedDb . '`?\.`?([a-zA-Z0-9_]+)`?\s+TO\s+/i', $line, $m)) {
                $privs['exec_function'] = true;
                $functions[] = $m[1];
            }

            if (preg_match('/^GRANT\s+EXECUTE\s+ON\s+PROCEDURE\s+`?' . $escapedDb . '`?\.`?([a-zA-Z0-9_]+)`?\s+TO\s+/i', $line, $m)) {
                $privs['exec_procedure'] = true;
                $procedures[] = $m[1];
            }
        }

        return [
            'privileges' => $privs,
            'functions' => array_values(array_unique($functions)),
            'procedures' => array_values(array_unique($procedures)),
        ];
    }

    public static function sanitizeGrant(string $grant): string
    {
        return (string) preg_replace(
            "/IDENTIFIED BY PASSWORD '[^']*'/i",
            "IDENTIFIED BY PASSWORD '***'",
            $grant
        );
    }
}
