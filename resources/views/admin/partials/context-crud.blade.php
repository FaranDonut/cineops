<div class="space-y-6">
    {{-- Aturan Pemisahan Alur & Pengalihan ke Dashboard Pemesanan --}}
    <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-bold text-sm">Aturan Pemisahan Alur CRUD Manajerial</p>
            <p class="mt-0.5">
                CRUD Manajerial hanya mengeksekusi <code class="font-code">SELECT / INSERT / UPDATE / DELETE</code> pada 4 tabel master ERD
                (<code class="font-code">movie</code>, <code class="font-code">jadwal_tayang</code>, <code class="font-code">makanan_minuman</code>, <code class="font-code">pelanggan</code>).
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

    {{-- Pencarian Master & Navigasi Sub-Modul CRUD --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
            <input type="hidden" name="context" value="crud">
            <input type="text" name="q" value="{{ $crudSearch }}" placeholder="Cari judul film atau nama F&B..."
                   class="w-64 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <button type="submit" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900 cursor-pointer">Cari</button>
            @if($crudSearch !== '')
                <a href="{{ route('admin.dashboard', ['context' => 'crud']) }}" class="text-xs font-semibold text-slate-700 hover:underline">Reset</a>
            @endif
        </form>

        <nav aria-label="Navigasi tabel master ERD" class="flex flex-wrap gap-1.5">
            @foreach(['all' => 'Semua (4)', 'movie' => 'Film', 'jadwal' => 'Jadwal Tayang', 'fnb' => 'F&B', 'pelanggan' => 'Pelanggan'] as $slug => $label)
                <button type="button" data-crud-filter="{{ $slug }}"
                        class="crud-filter-btn rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $slug === 'all' ? 'bg-blue-800 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                    {{ $label }}
                </button>
            @endforeach
        </nav>
    </div>

    {{-- 1. CRUD FILM (movie) --}}
    <div data-crud-section="movie" class="crud-section rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">1. Master Film (<code class="text-blue-800">movie</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.movie.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="judul" placeholder="Judul Film" required class="sm:col-span-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="text" name="genre" placeholder="Genre (mis. Sci-Fi)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah Film</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">ID</th>
                        <th class="px-3 py-2 text-left">Judul</th>
                        <th class="px-3 py-2 text-left">Genre</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($movies as $m)
                        <tr>
                            <form method="POST" action="{{ route('admin.crud.movie.update', $m->id_movie) }}">
                                @csrf @method('PUT')
                                <td class="px-3 py-2 font-code text-slate-600">#{{ $m->id_movie }}</td>
                                <td class="px-3 py-2"><input type="text" name="judul" value="{{ $m->judul }}" class="w-full rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="text" name="genre" value="{{ $m->genre }}" class="w-full rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <button type="submit" class="rounded bg-blue-800 px-2.5 py-1 font-semibold text-white hover:bg-blue-900 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.movie.destroy', $m->id_movie) }}" onsubmit="return confirm('Hapus film ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-700 px-2.5 py-1 font-semibold text-white hover:bg-red-800 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 2. CRUD JADWAL TAYANG (jadwal_tayang) --}}
    <div data-crud-section="jadwal" class="crud-section rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">2. Jadwal Tayang (<code class="text-blue-800">jadwal_tayang</code> : Anti-Bentrok Studio)</h3>
        <form method="POST" action="{{ route('admin.crud.jadwal.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-6 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <select name="id_movie" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                @foreach($movies as $m)
                    <option value="{{ $m->id_movie }}">{{ $m->judul }}</option>
                @endforeach
            </select>
            <input type="text" name="studio" placeholder="Studio (mis. Studio 1)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="datetime-local" name="jam_tayang" value="{{ now()->addDays(2)->setTime(14, 0)->format('Y-m-d\TH:i') }}" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="harga_tiket" value="55000" min="10000" step="5000" placeholder="Harga Tiket" required class="font-code rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="stok_kursi" value="48" min="16" max="120" placeholder="Stok Kursi" required class="font-code rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah Jadwal</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Film</th>
                        <th class="px-3 py-2 text-left">Studio</th>
                        <th class="px-3 py-2 text-left">Jam Tayang</th>
                        <th class="px-3 py-2 text-left">Harga Tiket</th>
                        <th class="px-3 py-2 text-left">Stok Kursi</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($allShowtimes as $j)
                        <tr>
                            <form method="POST" action="{{ route('admin.crud.jadwal.update', $j->id_jadwal) }}">
                                @csrf @method('PUT')
                                <td class="px-3 py-2">
                                    <select name="id_movie" class="rounded border border-slate-300 px-2 py-1">
                                        @foreach($movies as $m)
                                            <option value="{{ $m->id_movie }}" {{ $j->id_movie === $m->id_movie ? 'selected' : '' }}>{{ $m->judul }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2"><input type="text" name="studio" value="{{ $j->studio }}" class="w-28 rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="datetime-local" name="jam_tayang" value="{{ $j->jam_tayang->format('Y-m-d\TH:i') }}" class="font-code rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="number" name="harga_tiket" value="{{ $j->harga_tiket }}" class="font-code w-24 rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="number" name="stok_kursi" value="{{ $j->stok_kursi }}" class="font-code w-20 rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <button type="submit" class="rounded bg-blue-800 px-2.5 py-1 font-semibold text-white hover:bg-blue-900 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.jadwal.destroy', $j->id_jadwal) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-700 px-2.5 py-1 font-semibold text-white hover:bg-red-800 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 3. CRUD F&B (makanan_minuman) --}}
    <div data-crud-section="fnb" class="crud-section rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">3. Master F&amp;B (<code class="text-blue-800">makanan_minuman</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.fnb.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-5 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="nama" placeholder="Nama Menu F&B" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <select name="kategori" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                <option value="Makanan">Makanan</option>
                <option value="Minuman">Minuman</option>
                <option value="Snack">Snack</option>
                <option value="Combo">Combo</option>
            </select>
            <input type="number" name="harga" placeholder="Harga" min="1000" required class="font-code rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="number" name="stok" placeholder="Stok" min="0" required class="font-code rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah F&amp;B</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700 uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Nama</th>
                        <th class="px-3 py-2 text-left">Kategori</th>
                        <th class="px-3 py-2 text-left">Harga</th>
                        <th class="px-3 py-2 text-left">Stok</th>
                        <th class="px-3 py-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($allFnb as $f)
                        <tr>
                            <form method="POST" action="{{ route('admin.crud.fnb.update', $f->id_makanan) }}">
                                @csrf @method('PUT')
                                <td class="px-3 py-2"><input type="text" name="nama" value="{{ $f->nama }}" class="w-full rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2">
                                    <select name="kategori" class="rounded border border-slate-300 px-2 py-1">
                                        @foreach(['Makanan', 'Minuman', 'Snack', 'Combo'] as $kat)
                                            <option value="{{ $kat }}" {{ $f->kategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2"><input type="number" name="harga" value="{{ $f->harga }}" class="w-24 rounded border border-slate-300 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2"><input type="number" name="stok" value="{{ $f->stok }}" class="w-20 rounded border border-slate-300 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <button type="submit" class="rounded bg-blue-800 px-2.5 py-1 font-semibold text-white hover:bg-blue-900 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.fnb.destroy', $f->id_makanan) }}" onsubmit="return confirm('Hapus menu ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-700 px-2.5 py-1 font-semibold text-white hover:bg-red-800 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. CRUD PELANGGAN --}}
    <div data-crud-section="pelanggan" class="crud-section rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <h3 class="font-code text-base font-bold text-slate-900">4. Master Pelanggan (<code class="text-blue-800">pelanggan</code>)</h3>
        <form method="POST" action="{{ route('admin.crud.pelanggan.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            @csrf
            <input type="text" name="nama" placeholder="Nama Pelanggan" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="text" name="no_hp" placeholder="No. HP" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <input type="email" name="email" placeholder="Email (Unik)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <button type="submit" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Tambah Pelanggan</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700 uppercase">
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
                                <td class="px-3 py-2"><input type="text" name="nama" value="{{ $p->nama }}" class="w-full rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2"><input type="text" name="no_hp" value="{{ $p->no_hp }}" class="w-full rounded border border-slate-300 px-2 py-1 font-code"></td>
                                <td class="px-3 py-2"><input type="email" name="email" value="{{ $p->email }}" class="w-full rounded border border-slate-300 px-2 py-1"></td>
                                <td class="px-3 py-2 flex items-center gap-1.5">
                                    <button type="submit" class="rounded bg-blue-800 px-2.5 py-1 font-semibold text-white hover:bg-blue-900 cursor-pointer">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.crud.pelanggan.destroy', $p->id_pelanggan) }}" onsubmit="return confirm('Hapus pelanggan?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded bg-red-700 px-2.5 py-1 font-semibold text-white hover:bg-red-800 cursor-pointer">Hapus</button>
                            </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('.crud-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.crudFilter;
        document.querySelectorAll('.crud-filter-btn').forEach(b => {
            const active = b.dataset.crudFilter === target;
            b.classList.toggle('bg-blue-800', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('bg-white', !active);
            b.classList.toggle('border', !active);
            b.classList.toggle('border-slate-200', !active);
            b.classList.toggle('text-slate-700', !active);
        });
        document.querySelectorAll('.crud-section').forEach(sec => {
            sec.classList.toggle('hidden', target !== 'all' && sec.dataset.crudSection !== target);
        });
    });
});
</script>
@endpush
