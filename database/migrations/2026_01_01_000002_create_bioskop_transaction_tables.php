<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_tayang', function (Blueprint $table) {
            $table->integer('id_jadwal', true);
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('cinema_id')->constrained('cinemas')->cascadeOnDelete();
            $table->integer('id_movie');
            $table->foreignId('studio_id')->constrained('studios')->cascadeOnDelete();
            $table->string('studio', 60);
            $table->dateTime('jam_tayang');
            $table->dateTime('ends_at');
            $table->integer('harga_tiket');
            $table->integer('stok_kursi');
            $table->enum('status', ['scheduled', 'cancelled', 'completed'])->default('scheduled');
            $table->timestamps();

            $table->unique(['studio_id', 'jam_tayang'], 'uq_jadwal_studio_jam');
            $table->index(['tenant_id', 'jam_tayang'], 'idx_jadwal_tenant_jam');
            $table->index(['studio_id', 'jam_tayang', 'ends_at'], 'idx_jadwal_overlap');

            $table->foreign('id_movie', 'jadwal_tayang_ibfk_1')
                ->references('id_movie')
                ->on('movie')
                ->cascadeOnDelete();
        });

        Schema::create('seat_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('id_jadwal');
            $table->foreignId('studio_seat_id')->constrained('studio_seats')->cascadeOnDelete();
            $table->foreignId('locked_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('lock_token', 64);
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->unique(['id_jadwal', 'studio_seat_id'], 'uq_seat_locks_jadwal_seat');
            $table->index('expires_at', 'idx_seat_locks_expires');
            $table->index(['id_jadwal', 'expires_at'], 'idx_seat_locks_jadwal_exp');

            $table->foreign('id_jadwal', 'seat_locks_jadwal_fk')
                ->references('id_jadwal')
                ->on('jadwal_tayang')
                ->cascadeOnDelete();
        });

        Schema::create('pesanan', function (Blueprint $table) {
            $table->integer('id_pesanan', true);
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('cinema_id')->constrained('cinemas')->cascadeOnDelete();
            $table->string('order_code', 32)->unique();
            $table->integer('id_pelanggan');
            $table->foreignId('cashier_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('tanggal_pesan')->useCurrent();
            $table->enum('metode_bayar', ['QRIS', 'Transfer', 'Tunai', 'Kartu'])->default('QRIS');
            $table->enum('status_bayar', ['Pending', 'Lunas', 'Dibatalkan', 'Refund'])->default('Pending');
            $table->integer('subtotal_tiket')->default(0);
            $table->integer('subtotal_makanan')->default(0);
            $table->integer('diskon')->default(0);
            $table->integer('pajak')->default(0);
            $table->integer('total_bayar')->default(0);
            $table->integer('uang_dibayar')->default(0);
            $table->integer('kembalian')->default(0);
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index('tanggal_pesan', 'idx_pesanan_tanggal');
            $table->index(['tenant_id', 'status_bayar'], 'idx_pesanan_tenant_status');
            $table->foreign('id_pelanggan', 'pesanan_ibfk_1')
                ->references('id_pelanggan')
                ->on('pelanggan');
        });

        Schema::create('tiket', function (Blueprint $table) {
            $table->integer('id_tiket', true);
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('id_pesanan');
            $table->integer('id_jadwal');
            $table->foreignId('studio_seat_id')->nullable()->constrained('studio_seats')->nullOnDelete();
            $table->string('kursi', 10);
            $table->integer('harga_kursi')->default(0);
            $table->string('ticket_code', 36)->unique();
            $table->enum('status', ['active', 'used', 'cancelled'])->default('active');

            $table->unique(['id_jadwal', 'kursi'], 'uq_tiket_jadwal_kursi');
            $table->foreign('id_pesanan', 'tiket_ibfk_1')
                ->references('id_pesanan')
                ->on('pesanan')
                ->cascadeOnDelete();
            $table->foreign('id_jadwal', 'tiket_ibfk_2')
                ->references('id_jadwal')
                ->on('jadwal_tayang');
        });

        Schema::create('detail_pesanan_makanan', function (Blueprint $table) {
            $table->integer('id_detail', true);
            $table->integer('id_pesanan');
            $table->integer('id_makanan');
            $table->integer('jumlah');
            $table->integer('harga_satuan')->default(0);
            $table->integer('subtotal')->default(0);

            $table->foreign('id_pesanan', 'detail_pesanan_makanan_ibfk_1')
                ->references('id_pesanan')
                ->on('pesanan')
                ->cascadeOnDelete();
            $table->foreign('id_makanan', 'detail_pesanan_makanan_ibfk_2')
                ->references('id_makanan')
                ->on('makanan_minuman');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('id_pesanan');
            $table->string('method', 30);
            $table->integer('amount_paid');
            $table->integer('change_amount')->default(0);
            $table->string('reference_no', 64)->nullable();
            $table->dateTime('paid_at');
            $table->timestamps();

            $table->foreign('id_pesanan', 'payments_pesanan_fk')
                ->references('id_pesanan')
                ->on('pesanan')
                ->cascadeOnDelete();
        });

        Schema::create('arsip_pesanan', function (Blueprint $table) {
            $table->integer('id_pesanan')->primary();
            $table->unsignedBigInteger('tenant_id')->default(1);
            $table->string('order_code', 32)->nullable();
            $table->integer('id_pelanggan');
            $table->dateTime('tanggal_pesan');
            $table->enum('metode_bayar', ['QRIS', 'Transfer', 'Tunai', 'Kartu']);
            $table->enum('status_bayar', ['Pending', 'Lunas', 'Dibatalkan', 'Refund']);
            $table->integer('total_bayar')->default(0);
            $table->dateTime('diarsipkan_pada')->useCurrent();
        });

        Schema::create('rekap_harian_bioskop', function (Blueprint $table) {
            $table->date('tanggal_rekap')->primary();
            $table->integer('jumlah_pesanan');
            $table->integer('total_tiket');
            $table->integer('total_makanan');
            $table->integer('total_pendapatan');
            $table->dateTime('dibuat_pada')->useCurrent();
        });

        Schema::create('simulasi_deadlock', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->string('nama', 50)->nullable();
            $table->integer('saldo')->nullable();
        });

        Schema::create('log_aktivitas_milestone', function (Blueprint $table) {
            $table->integer('id_log', true);
            $table->enum('kategori', ['TRANSAKSI', 'DEADLOCK', 'BENCHMARK', 'EVENT']);
            $table->string('aksi', 120);
            $table->string('status', 40);
            $table->text('detail');
            $table->decimal('durasi_ms', 10, 3)->default(0);
            $table->string('dieksekusi_oleh', 100);
            $table->dateTime('dibuat_pada')->useCurrent();

            $table->index(['kategori', 'dibuat_pada'], 'idx_log_milestone_kat_tgl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas_milestone');
        Schema::dropIfExists('simulasi_deadlock');
        Schema::dropIfExists('rekap_harian_bioskop');
        Schema::dropIfExists('arsip_pesanan');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('detail_pesanan_makanan');
        Schema::dropIfExists('tiket');
        Schema::dropIfExists('pesanan');
        Schema::dropIfExists('seat_locks');
        Schema::dropIfExists('jadwal_tayang');
    }
};
