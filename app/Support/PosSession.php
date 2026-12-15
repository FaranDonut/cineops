<?php

namespace App\Support;

use App\Models\Pelanggan;

class PosSession
{
    public const ROLE_KASIR = 'kasir';
    public const ROLE_PEMBELI = 'pembeli';

    private const KEY_ROLE = 'pos_auth_role';
    private const KEY_NAME = 'pos_auth_name';
    private const KEY_EMAIL = 'pos_auth_email';
    private const KEY_PELANGGAN_ID = 'pos_auth_pelanggan_id';

    public static function loginKasir(string $email, string $name = 'Kasir Utama (Admin)'): void
    {
        session()->put([
            self::KEY_ROLE => self::ROLE_KASIR,
            self::KEY_NAME => $name,
            self::KEY_EMAIL => $email,
            self::KEY_PELANGGAN_ID => null,
        ]);
    }

    public static function loginPembeli(Pelanggan $pelanggan): void
    {
        session()->put([
            self::KEY_ROLE => self::ROLE_PEMBELI,
            self::KEY_NAME => $pelanggan->nama,
            self::KEY_EMAIL => $pelanggan->email,
            self::KEY_PELANGGAN_ID => (int) $pelanggan->id_pelanggan,
        ]);
    }

    public static function logout(): void
    {
        session()->forget([self::KEY_ROLE, self::KEY_NAME, self::KEY_EMAIL, self::KEY_PELANGGAN_ID]);
        session()->invalidate();
        session()->regenerateToken();
    }

    public static function check(): bool
    {
        return in_array(self::role(), [self::ROLE_KASIR, self::ROLE_PEMBELI], true);
    }

    public static function role(): ?string
    {
        $role = session()->get(self::KEY_ROLE);

        return is_string($role) ? $role : null;
    }

    public static function isKasir(): bool
    {
        return self::role() === self::ROLE_KASIR;
    }

    public static function isPembeli(): bool
    {
        return self::role() === self::ROLE_PEMBELI;
    }

    public static function name(): string
    {
        return (string) (session()->get(self::KEY_NAME) ?? 'Pengguna');
    }

    public static function email(): string
    {
        return (string) (session()->get(self::KEY_EMAIL) ?? '');
    }

    public static function pelangganId(): ?int
    {
        $id = session()->get(self::KEY_PELANGGAN_ID);

        return $id ? (int) $id : null;
    }

    public static function pelanggan(): ?Pelanggan
    {
        $id = self::pelangganId();

        return $id ? Pelanggan::find($id) : null;
    }

    public static function actorKey(): string
    {
        if (self::isKasir()) {
            return 'kasir:' . self::email();
        }

        return 'pembeli:' . (self::pelangganId() ?? session()->getId());
    }
}
