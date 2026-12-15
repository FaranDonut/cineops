<div class="space-y-6">
    {{-- Aturan Pemisahan Alur & Pengalihan ke Dashboard Pemesanan --}}
    <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-bold text-sm">Aturan Pemisahan Alur CRUD Manajerial</p>
            <p class="mt-0.5">
                CRUD Manajerial hanya mengeksekusi <code class="font-code">SELECT / INSERT / UPDATE / DELETE</code> pada tabel master dasar
                (<code class="font-code">pelanggan</code>, <code class="font-code">movie</code>, <code class="font-code">studios</code>, <code class="font-code">studio_seats</code>, <code class="font-code">jadwal_tayang</code>, <code class="font-code">makanan_minuman</code>).
                Operasi yang menyentuh <strong>Stored Procedure, Function, atau Trigger</strong> (<code class="font-code">pesanan</code>, <code class="font-code">tiket</code>, <code class="font-code">detail_pesanan_makanan</code>)
                wajib diarahkan ke <strong>Dashboard Pemesanan (Kasir)</strong>.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.switchDashboardContext('pos')"
                    class="rounded-lg bg-amber-700 px-3 py-2 font-semibold text-white hover:bg-amber-800 cursor-pointer">
                Ke Dashboard Pemesanan (POS)
            </button>
            <a href="{{ route('admin.crud.transactional-redirect') }}"
               class="rounded-lg border border-amber-400 bg-white px-3 py-2 font-semibold text-amber-900 hover:bg-amber-100">
                Uji Guard Pengalihan
            </a>
        </div>
    </div>

    {{-- Pencarian Master --}}
    <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
        <input type="hidden" name="context" value="crud">
        <input type="text" name="q" value="{{ $crudSearch }}" placeholder="Cari judul film atau nama F&B..."
               class="w-full max-w-sm rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm">
        <button type="submit" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900 cursor-pointer">Cari</button>
        @if($crudSearch !== '')
            <a href="{{ route('admin.dashboard', ['context' => 'crud']) }}" class="text-xs font-semibold text-slate-600 hover:underline">Reset</a>
        @endif
    </form>

    {{-- 1. CRUD FILM (movie) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">1. Master Film (<code class="text-blue-800">movie</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.movie.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-6 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="judul" placeholder="Judul Film" required class="sm:col-span-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="text" name="genre" placeholder="Genre (mis. Sci-Fi)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="duration_minutes" value="120" min="30" max="360" placeholder="Durasi (mnt)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="text" name="age_rating" value="13+" placeholder="Rating" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <div class="flex gap-2">
                <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                    <option value="now_showing">Now Showing</option>
                    <option value="coming_soon">Coming Soon</option>
                    <option value="archived">Archived</option>
                </select>
                <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah</button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Judul</th>
                        <th class="px-3 py-2 text-left">Genre</th>
                        <th class="px-3 py-2 text-left">Durasi</th>
                        <th class="px-3 py-2 text-left">Rating</th>
                        <th class="px-3 py-2 text-left">Status</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($movies as $m)
                        <tr>
                            <form method="POST" action="{{ route('admin.crud.movie.update', $m->id_movie) }}">
                                @csrf @method('PUT')
                                <td class="px-3 py-2"><input type="text" name="judul" value="{{ $m->judul }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="text" name="genre" value="{{ $m->genre }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="number" name="duration_minutes" value="{{ $m->duration_minutes }}" class="w-20 rounded border border-slate-200 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2"><input type="text" name="age_rating" value="{{ $m->age_rating }}" class="w-16 rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2">
                                    <select name="status" class="rounded border border-slate-200 px-2 py-1">
                                        @foreach(['now_showing' => 'Now Showing', 'coming_soon' => 'Coming Soon', 'archived' => 'Archived'] as $k => $v)
                                            <option value="{{ $k }}" {{ $m->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <button type="submit" class="rounded bg-blue-700 px-2.5 py-1 font-semibold text-white hover:bg-blue-800 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.movie.destroy', $m->id_movie) }}" onsubmit="return confirm('Hapus film ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 2. CRUD STUDIO & SEAT MAP BUILDER --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">2. Studio &amp; Seat Map Builder (<code class="text-blue-800">studios</code> &amp; <code class="text-blue-800">studio_seats</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.studios.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-5 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <select name="cinema_id" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                @foreach($cinemas as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="text" name="name" placeholder="Nama Studio (mis. Studio 3)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="rows_count" value="6" min="2" max="16" placeholder="Baris" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="cols_count" value="8" min="4" max="20" placeholder="Kolom" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Buat Studio + Kursi</button>
        </form>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach($studios as $studio)
                <div class="rounded-xl border border-slate-200 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-bold text-sm text-slate-900">{{ $studio->name }}</p>
                            <p class="text-xs text-slate-500">{{ $studio->cinema?->name }} · {{ $studio->rows_count }}x{{ $studio->cols_count }} ({{ $studio->seats->where('is_active', true)->where('is_aisle', false)->count() }} kursi aktif)</p>
                        </div>
                        <form method="POST" action="{{ route('admin.crud.studios.destroy', $studio->id) }}" onsubmit="return confirm('Hapus studio?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="rounded bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-200 cursor-pointer">Hapus</button>
                        </form>
                    </div>

                    <details class="text-xs">
                        <summary class="cursor-pointer font-semibold text-blue-800 hover:underline">Konfigurasi Kursi Studio (Tier / Lorong / Nonaktif)</summary>
                        <div class="mt-3 max-h-56 overflow-y-auto space-y-1.5 pr-1">
                            @foreach($studio->seats->take(24) as $seat)
                                <form method="POST" action="{{ route('admin.crud.studio-seats.update', $seat->id) }}" class="flex items-center justify-between gap-2 rounded border border-slate-100 bg-slate-50 px-2 py-1">
                                    @csrf @method('PUT')
                                    <span class="font-code font-bold w-10">{{ $seat->seat_code }}</span>
                                    <select name="seat_tier_id" class="rounded border border-slate-200 px-1.5 py-0.5 text-[11px]">
                                        @foreach($seatTiers as $tier)
                                            <option value="{{ $tier->id }}" {{ $seat->seat_tier_id === $tier->id ? 'selected' : '' }}>{{ $tier->name }}</option>
                                        @endforeach
                                    </select>
                                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="is_aisle" value="1" {{ $seat->is_aisle ? 'checked' : '' }}> Lorong</label>
                                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="is_active" value="1" {{ $seat->is_active ? 'checked' : '' }}> Aktif</label>
                                    <button type="submit" class="rounded bg-blue-700 px-2 py-0.5 text-[11px] font-semibold text-white cursor-pointer">Set</button>
                                </form>
                            @endforeach
                        </div>
                    </details>
                </div>
            @endforeach
        </div>
    </div>

    {{-- 3. CRUD JADWAL TAYANG (Anti-Overlap) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">3. Jadwal Tayang (<code class="text-blue-800">jadwal_tayang</code> : Validasi Anti-Bentrok Studio)</h3>
        <form method="POST" action="{{ route('admin.crud.jadwal.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-5 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <select name="id_movie" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                @foreach($movies as $m)
                    <option value="{{ $m->id_movie }}">{{ $m->judul }} ({{ $m->duration_minutes }}m)</option>
                @endforeach
            </select>
            <select name="studio_id" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                @foreach($studios as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
            <input type="datetime-local" name="jam_tayang" value="{{ now()->addDay()->setTime(14, 0)->format('Y-m-d\TH:i') }}" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="harga_tiket" value="55000" min="10000" step="5000" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah Jadwal</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Film</th>
                        <th class="px-3 py-2 text-left">Studio</th>
                        <th class="px-3 py-2 text-left">Mulai - Selesai</th>
                        <th class="px-3 py-2 text-left">Harga Dasar</th>
                        <th class="px-3 py-2 text-left">Sisa Kursi</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($allShowtimes as $j)
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $j->movie?->judul }}</td>
                            <td class="px-3 py-2">{{ $j->studio }}</td>
                            <td class="px-3 py-2 font-code">{{ $j->jam_tayang->format('d/m/Y H:i') }} - {{ $j->ends_at->format('H:i') }}</td>
                            <td class="px-3 py-2 font-code">Rp {{ number_format($j->harga_tiket, 0, ',', '.') }}</td>
                            <td class="px-3 py-2 font-code">{{ $j->stok_kursi }}</td>
                            <td class="px-3 py-2">
                                <form method="POST" action="{{ route('admin.crud.jadwal.destroy', $j->id_jadwal) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. CRUD F&B (makanan_minuman) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">4. Master F&amp;B (<code class="text-blue-800">makanan_minuman</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.fnb.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-6 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="nama" placeholder="Nama Menu F&B" required class="sm:col-span-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <select name="kategori" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                <option value="Makanan">Makanan</option>
                <option value="Minuman">Minuman</option>
                <option value="Snack">Snack</option>
                <option value="Combo">Combo</option>
            </select>
            <input type="number" name="harga" placeholder="Harga" min="1000" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="stok" placeholder="Stok" min="0" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <div class="flex gap-2">
                <input type="number" name="min_stock_alert" value="5" min="1" class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs" title="Batas stok minimum">
                <button type="submit" class="w-full rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah</button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Menu</th>
                        <th class="px-3 py-2 text-left">Kategori</th>
                        <th class="px-3 py-2 text-left">Harga</th>
                        <th class="px-3 py-2 text-left">Stok</th>
                        <th class="px-3 py-2 text-left">Min Alert</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($allFnb as $f)
                        <tr>
                            <form method="POST" action="{{ route('admin.crud.fnb.update', $f->id_makanan) }}">
                                @csrf @method('PUT')
                                <td class="px-3 py-2"><input type="text" name="nama" value="{{ $f->nama }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2">
                                    <select name="kategori" class="rounded border border-slate-200 px-2 py-1">
                                        @foreach(['Makanan', 'Minuman', 'Snack', 'Combo'] as $kat)
                                            <option value="{{ $kat }}" {{ $f->kategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2"><input type="number" name="harga" value="{{ $f->harga }}" class="w-24 rounded border border-slate-200 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2"><input type="number" name="stok" value="{{ $f->stok }}" class="w-20 rounded border border-slate-200 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2"><input type="number" name="min_stock_alert" value="{{ $f->min_stock_alert }}" class="w-16 rounded border border-slate-200 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <input type="hidden" name="is_available" value="1">
                                    <button type="submit" class="rounded bg-blue-700 px-2.5 py-1 font-semibold text-white hover:bg-blue-800 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.fnb.destroy', $f->id_makanan) }}" onsubmit="return confirm('Hapus menu ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 5. CRUD PELANGGAN --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">5. Master Pelanggan (<code class="text-blue-800">pelanggan</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.pelanggan.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="nama" placeholder="Nama Pelanggan" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="text" name="no_hp" placeholder="No. HP" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="email" name="email" placeholder="Email" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah Pelanggan</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Nama</th>
                        <th class="px-3 py-2 text-left">No. HP</th>
                        <th class="px-3 py-2 text-left">Email</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($pelangganList as $p)
                        <tr>
                            <form method="POST" action="{{ route('admin.crud.pelanggan.update', $p->id_pelanggan) }}">
                                @csrf @method('PUT')
                                <td class="px-3 py-2"><input type="text" name="nama" value="{{ $p->nama }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="text" name="no_hp" value="{{ $p->no_hp }}" class="w-full rounded border border-slate-200 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2"><input type="email" name="email" value="{{ $p->email }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <button type="submit" class="rounded bg-blue-700 px-2.5 py-1 font-semibold text-white hover:bg-blue-800 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.pelanggan.destroy', $p->id_pelanggan) }}" onsubmit="return confirm('Hapus pelanggan?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 6. CRUD CABANG BIOSKOP (cinemas) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">6. Cabang Bioskop (<code class="text-blue-800">cinemas</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.cinemas.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="name" placeholder="Nama Cabang" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="text" name="city" placeholder="Kota" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="text" name="address" placeholder="Alamat Lengkap" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah Cabang</button>
        </form>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Nama Cabang</th>
                        <th class="px-3 py-2 text-left">Kota</th>
                        <th class="px-3 py-2 text-left">Alamat</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($cinemas as $c)
                        <tr>
                            <form method="POST" action="{{ route('admin.crud.cinemas.update', $c->id) }}">
                                @csrf @method('PUT')
                                <td class="px-3 py-2"><input type="text" name="name" value="{{ $c->name }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="text" name="city" value="{{ $c->city }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="text" name="address" value="{{ $c->address }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <button type="submit" class="rounded bg-blue-700 px-2.5 py-1 font-semibold text-white hover:bg-blue-800 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.cinemas.destroy', $c->id) }}" onsubmit="return confirm('Hapus cabang?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 7. CRUD TIER KURSI (seat_tiers) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">7. Tier Harga Kursi (<code class="text-blue-800">seat_tiers</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.seat-tiers.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="name" placeholder="Nama Tier (mis. Sweetbox)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="price_modifier" placeholder="Tambahan Harga (Rp)" min="0" value="0" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-code">
            <input type="color" name="color_hex" value="#1E40AF" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2 py-1">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah Tier</button>
        </form>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Nama Tier</th>
                        <th class="px-3 py-2 text-left">Tambahan Harga</th>
                        <th class="px-3 py-2 text-left">Warna</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($seatTiers as $t)
                        <tr>
                            <form method="POST" action="{{ route('admin.crud.seat-tiers.update', $t->id) }}">
                                @csrf @method('PUT')
                                <td class="px-3 py-2"><input type="text" name="name" value="{{ $t->name }}" class="w-full rounded border border-slate-200 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="number" name="price_modifier" value="{{ $t->price_modifier }}" class="w-28 rounded border border-slate-200 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2"><input type="color" name="color_hex" value="{{ $t->color_hex }}" class="h-7 w-14 rounded border border-slate-200"></td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <button type="submit" class="rounded bg-blue-700 px-2.5 py-1 font-semibold text-white hover:bg-blue-800 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.seat-tiers.destroy', $t->id) }}" onsubmit="return confirm('Hapus tier kursi?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 8. MANAJEMEN STAFF KASIR (users) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">8. Staff Kasir Tenant (<code class="text-blue-800">users</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.staff.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-6 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="name" placeholder="Nama Kasir" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="email" name="email" placeholder="Email Kasir" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="text" name="phone" placeholder="No. HP" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <select name="cinema_id" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                @foreach($cinemas as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="password" name="password" placeholder="Kata Sandi (min 6)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah Kasir</button>
        </form>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Nama</th>
                        <th class="px-3 py-2 text-left">Email</th>
                        <th class="px-3 py-2 text-left">Cabang</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($staffUsers as $stf)
                        <tr>
                            <td class="px-3 py-2 font-semibold text-slate-900">{{ $stf->name }}</td>
                            <td class="px-3 py-2 font-code">{{ $stf->email }}</td>
                            <td class="px-3 py-2">{{ $stf->cinema?->name ?? '-' }}</td>
                            <td class="px-3 py-2">
                                @if($stf->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.crud.staff.destroy', $stf->id) }}" onsubmit="return confirm('Hapus akun kasir ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700 cursor-pointer">Hapus</button>
                                    </form>
                                @else
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">Aktif</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
