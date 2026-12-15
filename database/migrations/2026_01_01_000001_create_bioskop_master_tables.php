<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->timestamps();
        });

        Schema::create('cinemas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('city', 80)->nullable();
            $table->string('address', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'name'], 'idx_cinemas_tenant_name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
            $table->foreignId('cinema_id')->nullable()->after('tenant_id')->constrained('cinemas')->nullOnDelete();
            $table->enum('role', ['kasir', 'pembeli'])->default('pembeli')->after('email');
            $table->string('phone', 25)->nullable()->after('role');

            $table->index(['tenant_id', 'role'], 'idx_users_tenant_role');
        });

        Schema::create('pelanggan', function (Blueprint $table) {
            $table->integer('id_pelanggan', true);
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama', 100);
            $table->string('no_hp', 20);
            $table->string('email', 100);
            $table->timestamps();

            $table->unique(['tenant_id', 'email'], 'uq_pelanggan_tenant_email');
            $table->index('nama', 'idx_pelanggan_nama');
        });

        Schema::create('movie', function (Blueprint $table) {
            $table->integer('id_movie', true);
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('judul', 120);
            $table->string('genre', 60);
            $table->unsignedSmallInteger('duration_minutes')->default(120);
            $table->string('age_rating', 15)->default('13+');
            $table->string('poster_url', 255)->nullable();
            $table->text('synopsis')->nullable();
            $table->enum('status', ['now_showing', 'coming_soon', 'archived'])->default('now_showing');
            $table->timestamps();

            $table->index('judul', 'idx_movie_judul');
            $table->index(['tenant_id', 'status'], 'idx_movie_tenant_status');
        });

        Schema::create('studios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('cinema_id')->constrained('cinemas')->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedTinyInteger('rows_count')->default(8);
            $table->unsignedTinyInteger('cols_count')->default(10);
            $table->timestamps();

            $table->unique(['cinema_id', 'name'], 'uq_studios_cinema_name');
        });

        Schema::create('seat_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 50);
            $table->integer('price_modifier')->default(0);
            $table->string('color_hex', 16)->default('#1E40AF');
            $table->timestamps();

            $table->unique(['tenant_id', 'name'], 'uq_seat_tiers_tenant_name');
        });

        Schema::create('studio_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained('studios')->cascadeOnDelete();
            $table->string('row_label', 4);
            $table->unsignedTinyInteger('col_number');
            $table->string('seat_code', 10);
            $table->foreignId('seat_tier_id')->constrained('seat_tiers');
            $table->boolean('is_aisle')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['studio_id', 'seat_code'], 'uq_studio_seats_code');
            $table->index(['studio_id', 'row_label', 'col_number'], 'idx_studio_seats_grid');
        });

        Schema::create('makanan_minuman', function (Blueprint $table) {
            $table->integer('id_makanan', true);
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->enum('kategori', ['Makanan', 'Minuman', 'Snack', 'Combo'])->default('Makanan');
            $table->integer('harga');
            $table->integer('stok')->default(0);
            $table->integer('min_stock_alert')->default(5);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('nama', 'idx_makanan_nama');
            $table->index(['tenant_id', 'kategori'], 'idx_makanan_tenant_kat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('makanan_minuman');
        Schema::dropIfExists('studio_seats');
        Schema::dropIfExists('seat_tiers');
        Schema::dropIfExists('studios');
        Schema::dropIfExists('movie');
        Schema::dropIfExists('pelanggan');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_tenant_role');
            $table->dropConstrainedForeignId('cinema_id');
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['role', 'phone']);
        });

        Schema::dropIfExists('cinemas');
        Schema::dropIfExists('tenants');
    }
};
