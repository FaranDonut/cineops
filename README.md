# CineOps POS Bioskop

Aplikasi **POS Bioskop & Pemesanan Tiket + F&B** berbasis **Laravel 12 + MySQL + Tailwind CSS v4 (Vite 7)** dengan skema database 3NF terintegrasi penuh dengan Stored Procedure, Stored Function, Trigger (`BEFORE`/`AFTER`), View, Indexing, Transaksi Atomik, Deadlock Resolution, Hak Akses 2 Peran (`GRANT`/`REVOKE`), dan Event Scheduler.

## Fitur Utama
- **2 Peran RBAC:**
  - **Kasir (Admin):** Workspace 1 halaman dengan 3 konteks in-page tanpa reload:
    1. **Dashboard Pemesanan (Kasir):** Denah kursi auditorium interaktif (kunci kursi sementara TTL 5 menit), Concession F&B, Keranjang POS *ticket-stub*, perhitungan kembalian cepat, pelunasan, pembatalan (pemulihan stok via Trigger), cetak struk/e-tiket, okupansi studio live, dan ekspor CSV.
    2. **CRUD Manajerial:** Operasi `SELECT`, `INSERT`, `UPDATE`, `DELETE` langsung di frontend untuk 4 tabel master ERD (`movie`, `jadwal_tayang` anti-bentrok, `makanan_minuman`, `pelanggan`) dengan guard pengalihan otomatis ke Dashboard Pemesanan untuk tabel transaksi.
    3. **Milestone 1–4 & Pengujian:** Audit skema `information_schema`, CTE/Subquery/Views, Benchmark Indexing (`IGNORE INDEX` vs `FORCE INDEX` + `EXPLAIN` pada 3.000 baris transaksional), simulasi Deadlock & *consistent lock ordering*, audit `SHOW GRANTS` 2 peran, serta Event Scheduler (`23:59` rekap harian & arsip `> 30 hari`).
  - **Pembeli:** Portal mandiri untuk registrasi/login, melihat film & jadwal tayang, memilih kursi interaktif dengan timer kunci kursi, bundling F&B, checkout, dan membuka e-tiket pribadi.

## Skema Database (`project_bioskop`)
7 tabel inti ERD (3NF):
- `movie` (`id_movie`, `judul`, `genre`)
- `pelanggan` (`id_pelanggan`, `nama`, `no_hp`, `email` UNIQUE)
- `jadwal_tayang` (`id_jadwal`, `id_movie`, `studio`, `jam_tayang`, `harga_tiket`, `stok_kursi`)
- `pesanan` (`id_pesanan`, `id_pelanggan`, `tanggal_pesan`, `metode_bayar`, `status_bayar`)
- `makanan_minuman` (`id_makanan`, `nama`, `kategori`, `harga`, `stok`)
- `tiket` (`id_tiket`, `id_jadwal`, `id_pesanan`, `kursi`)
- `detail_pesanan_makanan` (`id_detail`, `id_pesanan`, `id_makanan`, `jumlah`)

Ditambah 2 tabel pendukung Event Scheduler Milestone 4: `rekap_harian_bioskop` dan `arsip_pesanan`.

## Cara Menjalankan (Windows — 1 Klik)
1. Pastikan PHP >= 8.2 dan MySQL/MariaDB (XAMPP/Laragon) terpasang.
2. Klik dua kali `JALANKAN_BIOSKOP.bat` — script otomatis memeriksa `.env`, MySQL, migrasi + seeder awal, build Vite, lalu membuka browser.

Atau jalankan manual lewat terminal:
```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

## Akun Demo Siap Pakai
| Peran | Email | Kata Sandi / No. HP |
| :--- | :--- | :--- |
| **Kasir (Admin)** | `kasir@cineops.id` | `password` |
| **Pembeli** | `budi@example.com` | `081234567890` |

## Pengujian Otomatis
```bash
php artisan test
```
