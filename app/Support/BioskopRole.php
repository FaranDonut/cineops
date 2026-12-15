<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class BioskopRole
{
    /** @var array<string, array<string, mixed>> */
    private static array $liveCache = [];

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'kasir' => [
                'key' => 'kasir',
                'label' => 'Kasir (Admin)',
                'title' => 'Kasir sebagai Admin',
                'mysql_user' => (string) config('database.connections.mysql_kasir.username', 'kasir_bioskop'),
                'connection' => 'mysql_kasir',
                'description' => 'Hak penuh pada database project_bioskop (ALL PRIVILEGES).',
            ],
            'pembeli' => [
                'key' => 'pembeli',
                'label' => 'Pembeli',
                'title' => 'Pembeli / Pelanggan',
                'mysql_user' => (string) config('database.connections.mysql_pembeli.username', 'pembeli_bioskop'),
                'connection' => 'mysql_pembeli',
                'description' => 'Hak terbatas: SELECT, INSERT pemesanan, dan EXECUTE SP/Function pemesanan (tanpa DELETE).',
            ],
        ];
    }

    public static function isValid(?string $role): bool
    {
        return $role !== null && array_key_exists($role, self::all());
    }

    public static function current(): string
    {
        $role = PosSession::role();

        return self::isValid($role) ? $role : 'kasir';
    }

    public static function meta(?string $role = null): array
    {
        $roles = self::all();
        $key = self::isValid($role) ? $role : self::current();

        return $roles[$key];
    }

    public static function db(?string $role = null): ConnectionInterface
    {
        return DB::connection((string) self::meta($role)['connection']);
    }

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
                    $rawGrants[] = self::sanitizeGrant((string) $vals[0]);
                }
            }
            $status['grants'] = $rawGrants;
        } catch (Throwable $e) {
            $status['error'] = $e->getMessage();
        }

        self::$liveCache[$key] = $status;

        return $status;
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
