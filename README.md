# Bioskop & F&B Dashboard (Laravel 12 — Satu Database MySQL Terpadu)

Aplikasi Laravel 12 untuk sistem operasional Bioskop & F&B dengan arsitektur:
- **Satu Database MySQL Terpadu (`project_bioskop`)** — menyatukan tabel sistem Laravel dan seluruh skema Bioskop & F&B tanpa database terpisah dan tanpa file `.sql` eksternal.
- **Satu Sistem Migration** (`database/migrations/`) — mengelola seluruh tabel, relasi, index, data awal, view, stored function, stored procedure, trigger, event, serta hak akses `GRANT` & `REVOKE` (`admin_bioskop`, `kasir_bioskop`, `viewer_bioskop`).
- **Otomatisasi `.bat`** — [`JALANKAN_BIOSKOP.bat`](JALANKAN_BIOSKOP.bat) menginisialisasi database, menjalankan seluruh migration, menyalakan server, dan membuka browser otomatis.
- **CRUD via Terminal** — [`CRUD_BIOSKOP.bat`](CRUD_BIOSKOP.bat) atau `php artisan bioskop:crud` untuk semua operasi Create, Read, Update, Delete dan uji hak akses MySQL.
- **Frontend Read-Only** — seluruh rute web hanya bersifat `GET` (menampilkan data lewat akun read-only `viewer_bioskop`).

Lihat panduan lengkap pada [`PANDUAN_UNTUK_DIYAR.md`](PANDUAN_UNTUK_DIYAR.md).
