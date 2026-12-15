# Panduan Proyek Laravel Bioskop & F&B (Satu Database MySQL + Migration Terpadu)

Proyek Laravel 12 ini menyatukan seluruh komponen aplikasi Laravel dan domain Bioskop & F&B ke dalam **satu database MySQL (`project_bioskop`)** yang dikelola sepenuhnya melalui **satu sistem Laravel Migration** (tanpa file `.sql` terpisah).

## Menjalankan Secara Otomatis (Windows)
1. Pastikan PHP >= 8.2 dan MySQL (XAMPP `C:\xamppnew` / `C:\xampp` atau Laragon) sudah menyala.
2. Double-click **`JALANKAN_BIOSKOP.bat`**.
   Script ini otomatis menjalankan:
   - Deteksi PHP & install `vendor` bila belum ada.
   - Pembuatan `.env` dan `php artisan key:generate` bila belum ada.
   - Pembuatan database MySQL tunggal `project_bioskop` (`CREATE DATABASE IF NOT EXISTS`).
   - Eksekusi penuh `php artisan migrate --force` (tabel sistem Laravel, seluruh tabel Bioskop, data awal, view `v_rekap_pesanan_bioskop`, 3 function, 3 procedure, 3 trigger, 2 event, dan 3 akun hak akses `GRANT & REVOKE`).
   - Menjalankan `php artisan serve` dan membuka browser ke frontend read-only.

## Struktur Migration Terpadu (`database/migrations/`)
1. `0001_01_01_000000_create_users_table.php` — `users`, `password_reset_tokens`, `sessions`
2. `0001_01_01_000001_create_cache_table.php` — `cache`, `cache_locks`
3. `0001_01_01_000002_create_jobs_table.php` — `jobs`, `job_batches`, `failed_jobs`
4. `2026_01_01_000001_create_bioskop_master_tables.php` — `pelanggan`, `movie`, `makanan_minuman`
5. `2026_01_01_000002_create_bioskop_transaction_tables.php` — `jadwal_tayang`, `pesanan`, `tiket`, `detail_pesanan_makanan`, `arsip_pesanan`, `rekap_harian_bioskop`, `simulasi_deadlock`
6. `2026_01_01_000003_seed_initial_bioskop_data.php` — data contoh awal (idempotent)
7. `2026_01_01_000004_create_bioskop_database_objects.php` — view `v_rekap_pesanan_bioskop`, 3 function (`fn_total_tiket`, `fn_total_makanan`, `fn_total_bayar`), 3 procedure (`sp_buat_pesanan`, `sp_pesan_tiket`, `sp_tambah_makanan`), 3 trigger, dan 2 event
8. `2026_01_01_000005_create_bioskop_grants_and_roles.php` — akun MySQL `admin_bioskop`, `kasir_bioskop` (dengan `REVOKE UPDATE`), dan `viewer_bioskop` (`SELECT` + `EXECUTE FUNCTION` untuk `fn_total_*`)

## CRUD Melalui Terminal (CLI)
Seluruh operasi **Create, Read, Update, dan Delete** dilakukan melalui terminal agar langsung memengaruhi database MySQL `project_bioskop`:

```bash
# Mode menu interaktif (atau double-click CRUD_BIOSKOP.bat)
php artisan bioskop:crud

# Contoh perintah langsung
php artisan bioskop:crud pelanggan list
php artisan bioskop:crud movie create --judul="Interstellar" --genre="Sci-Fi"
php artisan bioskop:crud movie update --id=16 --judul="Interstellar IMAX" --genre="Sci-Fi"
php artisan bioskop:crud movie delete --id=16

# Transaksi dengan Stored Procedure & uji GRANT/REVOKE
php artisan bioskop:crud pesanan create --pelanggan=1 --metode=QRIS --role=kasir
php artisan bioskop:crud grants test --role=admin
php artisan bioskop:crud grants test --role=kasir
php artisan bioskop:crud grants test --role=viewer
```

## Frontend Read-Only
Seluruh halaman web (`/`, `/pelanggan`, `/movie`, `/jadwal`, `/pesanan`, `/pesanan/{id}`, `/tiket`, `/makanan`, `/hak-akses`) hanya menampilkan data (rute `GET` murni, tanpa formulir tambah/edit/hapus) menggunakan akun MySQL read-only `viewer_bioskop`. Setiap perubahan dari terminal otomatis tampil di frontend saat halaman di-refresh.
