<div class="space-y-6">
    <div class="rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-xs text-blue-950">
        <strong>Alur Terhubung DB Automation:</strong> Checkout POS mengeksekusi Stored Procedure
        (<code class="font-code">sp_buat_pesanan</code>, <code class="font-code">sp_pesan_tiket</code>, <code class="font-code">sp_tambah_makanan</code>, <code class="font-code">sp_batalkan_pesanan</code>),
        Function (<code class="font-code">fn_total_*</code>), serta Trigger <code class="font-code">BEFORE/AFTER</code> secara atomik pada 7 tabel ERD.
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Pane: Showtime + Interactive Seat Map + F&B --}}
        <div class="space-y-6 lg:col-span-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="font-code text-base font-bold text-slate-900">Pilih Jadwal &amp; Denah Kursi Interaktif</h2>
                        <p class="text-xs text-slate-600">Klik kursi untuk mengunci sementara (TTL 5 menit) sebelum checkout</p>
                    </div>
                    <select id="pos-showtime-select" aria-label="Pilih jadwal tayang"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 focus:border-blue-700">
                        <option value="">-- Hanya F&amp;B (Tanpa Tiket) --</option>
                        @foreach($showtimes as $st)
                            <option value="{{ $st->id_jadwal }}" {{ $loop->first ? 'selected' : '' }}>
                                {{ $st->movie?->judul }} | {{ $st->studio }} ({{ $st->jam_tayang->format('d/m H:i') }}) · Sisa {{ $st->stok_kursi }} kursi
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Legenda Kursi (Non-Warna + Warna) --}}
                <div class="mb-4 flex flex-wrap items-center gap-4 text-xs text-slate-700">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded border border-blue-700 bg-white"></span> Tersedia</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded bg-amber-700 ring-2 ring-amber-300"></span> Dipilih Saya</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded bg-purple-700"></span> Dikunci Pengguna Lain</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded bg-slate-300 border border-slate-400"></span> Terjual (dicoret)</span>
                </div>

                <div class="mb-5 rounded-lg bg-slate-800 py-1.5 text-center font-code text-[11px] font-semibold tracking-widest text-slate-100 uppercase">
                    LAYAR AUDITORIUM
                </div>

                <div id="pos-seat-grid" class="overflow-x-auto pb-2">
                    <p class="py-8 text-center text-sm text-slate-600">Memuat denah kursi...</p>
                </div>
            </div>

            {{-- Grid F&B --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-code text-base font-bold text-slate-900">Menu Makanan &amp; Minuman (F&amp;B)</h2>
                        <p class="text-xs text-slate-600">Stok tervalidasi real-time oleh Trigger DB</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5" id="pos-fnb-filters">
                        @foreach(['Semua', 'Makanan', 'Minuman', 'Snack', 'Combo'] as $kat)
                            <button type="button" data-fnb-cat="{{ $kat }}"
                                    class="fnb-cat-btn rounded-lg px-2.5 py-1 text-xs font-semibold transition cursor-pointer {{ $kat === 'Semua' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                {{ $kat }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3" id="pos-fnb-grid">
                    @foreach($fnbItems as $item)
                        <div data-item-cat="{{ $item->kategori }}" class="pos-fnb-card flex flex-col justify-between rounded-xl border border-slate-200 p-3.5 hover:border-blue-300 transition">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $item->kategori }}</span>
                                    <span class="font-code text-xs {{ $item->stok <= 10 ? 'text-red-700 font-bold' : 'text-slate-600' }}">
                                        Stok: {{ $item->stok }}
                                    </span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-900">{{ $item->nama }}</p>
                                <p class="font-code mt-1 text-sm font-bold text-blue-800">Rp {{ number_format($item->harga, 0, ',', '.') }}</p>
                            </div>
                            <div class="mt-3 flex items-center justify-between gap-2">
                                <button type="button" aria-label="Kurangi {{ $item->nama }}"
                                        onclick="posUpdateFnb({{ $item->id_makanan }}, '{{ addslashes($item->nama) }}', {{ $item->harga }}, {{ $item->stok }}, -1)"
                                        class="h-9 w-9 rounded-lg border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">-</button>
                                <span id="fnb-qty-{{ $item->id_makanan }}" class="font-code text-sm font-bold text-slate-900">0</span>
                                <button type="button" aria-label="Tambah {{ $item->nama }}"
                                        onclick="posUpdateFnb({{ $item->id_makanan }}, '{{ addslashes($item->nama) }}', {{ $item->harga }}, {{ $item->stok }}, 1)"
                                        class="h-9 w-9 rounded-lg bg-blue-800 text-sm font-bold text-white hover:bg-blue-900 cursor-pointer">+</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Pane: POS Cart & Checkout --}}
        <div class="lg:col-span-4">
            <form method="POST" action="{{ route('admin.pos.checkout') }}" id="pos-checkout-form"
                  class="sticky top-20 rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                @csrf
                <input type="hidden" name="id_jadwal" id="form-id-jadwal">
                <div id="form-hidden-inputs"></div>

                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-code text-base font-bold text-slate-900">Keranjang POS Kasir</h2>
                </div>

                <div>
                    <label for="pos-pelanggan" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Pelanggan</label>
                    <select id="pos-pelanggan" name="id_pelanggan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Walk-In Customer --</option>
                        @foreach($pelangganList as $pl)
                            <option value="{{ $pl->id_pelanggan }}">{{ $pl->nama }} ({{ $pl->no_hp }})</option>
                        @endforeach
                    </select>
                    <input type="text" name="customer_name" placeholder="Nama Walk-In (opsional)"
                           class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                </div>

                <div class="space-y-2 rounded-xl bg-slate-50 p-3 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-600">Kursi Dipilih:</span>
                        <span id="cart-seats-label" class="font-code font-bold text-slate-900">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Subtotal Tiket:</span>
                        <span id="cart-tickets-subtotal" class="font-code font-semibold">Rp 0</span>
                    </div>
                    <div id="cart-fnb-list" class="space-y-1 border-t border-slate-200 pt-2 text-slate-700"></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2">
                        <span class="text-slate-600">Subtotal F&amp;B:</span>
                        <span id="cart-fnb-subtotal" class="font-code font-semibold">Rp 0</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="pos-metode" class="block text-xs font-semibold text-slate-700">Metode Bayar</label>
                        <select name="metode_bayar" id="pos-metode" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                            <option value="Tunai">Tunai</option>
                            <option value="QRIS">QRIS</option>
                            <option value="Transfer">Transfer</option>
                            <option value="Kartu">Kartu</option>
                        </select>
                    </div>
                    <div>
                        <label for="pos-status" class="block text-xs font-semibold text-slate-700">Status</label>
                        <select id="pos-status" name="status_bayar" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                            <option value="Lunas">Lunas (Langsung)</option>
                            <option value="Pending">Pending</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="pos-uang-dibayar" class="block text-xs font-semibold text-slate-700">Uang Dibayar (Tunai)</label>
                    <input type="number" name="uang_dibayar" id="pos-uang-dibayar" value="0" min="0"
                           class="font-code mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        <button type="button" onclick="posQuickCash('exact')" class="rounded border border-slate-300 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-200 cursor-pointer">Uang Pas</button>
                        <button type="button" onclick="posQuickCash(50000)" class="font-code rounded border border-slate-300 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-200 cursor-pointer">50rb</button>
                        <button type="button" onclick="posQuickCash(100000)" class="font-code rounded border border-slate-300 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-200 cursor-pointer">100rb</button>
                        <button type="button" onclick="posQuickCash(200000)" class="font-code rounded border border-slate-300 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-200 cursor-pointer">200rb</button>
                    </div>
                    <p class="mt-1.5 flex justify-between text-xs text-slate-700">
                        <span>Kembalian:</span>
                        <span id="pos-kembalian" class="font-code font-bold text-emerald-700">Rp 0</span>
                    </p>
                </div>

                <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                    <span class="text-sm font-bold text-slate-900">Total Tagihan</span>
                    <span id="cart-grand-total" class="font-code text-xl font-bold text-blue-800">Rp 0</span>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-amber-700 px-4 py-3 text-sm font-bold text-white hover:bg-amber-800 transition cursor-pointer">
                    Proses Transaksi &amp; Terbitkan Tiket
                </button>
            </form>
        </div>
    </div>

    {{-- Okupansi Studio Live --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between">
            <h3 class="font-code text-sm font-bold text-slate-900">Okupansi Studio Live</h3>
            <span class="text-xs text-slate-600">Dihitung real-time dari tabel tiket &amp; jadwal_tayang</span>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($occupancyRows as $occ)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-900 truncate">{{ $occ->judul }}</span>
                        <span class="font-code font-bold text-blue-800">{{ number_format((float) $occ->okupansi_persen, 1) }}%</span>
                    </div>
                    <p class="mt-0.5 text-slate-600">{{ $occ->studio }} · {{ \Carbon\Carbon::parse($occ->jam_tayang)->format('d/m H:i') }} · Sisa {{ $occ->stok_kursi }}</p>
                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                        <div class="h-full bg-blue-700" style="width: {{ min(100, max(0, (float) $occ->okupansi_persen)) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Daftar Transaksi Terakhir --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-code text-base font-bold text-slate-900">Riwayat Transaksi &amp; Manajemen Pesanan</h3>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="context" value="pos">
                <input type="text" name="order_q" value="{{ $orderSearch }}" placeholder="Cari ID order / pelanggan..."
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <select name="order_status" aria-label="Filter status pesanan" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <option value="">Semua Status</option>
                    @foreach(['Lunas', 'Pending', 'Dibatalkan'] as $st)
                        <option value="{{ $st }}" {{ $orderStatus === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-blue-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-slate-700 uppercase">
                    <tr>
                        <th class="px-3 py-2.5 font-semibold">Order</th>
                        <th class="px-3 py-2.5 font-semibold">Pelanggan</th>
                        <th class="px-3 py-2.5 font-semibold">Tiket &amp; Kursi</th>
                        <th class="px-3 py-2.5 font-semibold">F&amp;B</th>
                        <th class="px-3 py-2.5 font-semibold">Total</th>
                        <th class="px-3 py-2.5 font-semibold">Status</th>
                        <th class="px-3 py-2.5 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentOrders as $order)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-3 py-2.5 font-code font-semibold text-slate-900">{{ $order->order_code }}</td>
                            <td class="px-3 py-2.5">{{ $order->pelanggan?->nama ?? '-' }}</td>
                            <td class="px-3 py-2.5">
                                @if($order->tiket->isNotEmpty())
                                    <span class="font-medium">{{ $order->tiket->first()->jadwal?->movie?->judul }}</span>
                                    <span class="font-code text-blue-800">({{ $order->tiket->pluck('kursi')->join(', ') }})</span>
                                @else
                                    <span class="text-slate-600">Hanya F&amp;B</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                {{ $order->detailMakanan->map(fn($d) => ($d->makanan?->nama ?? 'Item') . ' x' . $d->jumlah)->join(', ') ?: '-' }}
                            </td>
                            <td class="px-3 py-2.5 font-code font-bold text-slate-900">Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</td>
                            <td class="px-3 py-2.5">
                                @php
                                    $badge = match($order->status_bayar) {
                                        'Lunas' => 'bg-emerald-100 text-emerald-900',
                                        'Pending' => 'bg-amber-100 text-amber-950',
                                        default => 'bg-red-100 text-red-900',
                                    };
                                @endphp
                                <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $badge }}">{{ $order->status_bayar }}</span>
                            </td>
                            <td class="px-3 py-2.5 flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('orders.receipt', $order->id_pesanan) }}"
                                   class="rounded border border-slate-300 px-2 py-1 font-semibold text-slate-700 hover:bg-slate-100">Struk</a>

                                @if($order->status_bayar === 'Pending')
                                    <form method="POST" action="{{ route('admin.pos.orders.pay', $order->id_pesanan) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="metode_bayar" value="{{ $order->metode_bayar }}">
                                        <button type="submit" class="rounded bg-emerald-700 px-2 py-1 font-semibold text-white hover:bg-emerald-800 cursor-pointer">Lunasi</button>
                                    </form>
                                @endif

                                @if($order->status_bayar !== 'Dibatalkan')
                                    <form method="POST" action="{{ route('admin.pos.orders.cancel', $order->id_pesanan) }}"
                                          onsubmit="return confirm('Batalkan pesanan ini? Kursi & stok F&B akan dipulihkan oleh Trigger AFTER DELETE.')" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded bg-red-700 px-2 py-1 font-semibold text-white hover:bg-red-800 cursor-pointer">Batal</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-slate-600">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const selectEl = document.getElementById('pos-showtime-select');
    const gridEl = document.getElementById('pos-seat-grid');
    const hiddenEl = document.getElementById('form-hidden-inputs');
    const formJadwalEl = document.getElementById('form-id-jadwal');

    let selectedSeats = new Map();
    let fnbCart = new Map();
    let lastGrandTotal = 0;

    function formatRp(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    window.posQuickCash = function (val) {
        const inp = document.getElementById('pos-uang-dibayar');
        if (!inp) return;
        inp.value = val === 'exact' ? lastGrandTotal : val;
        renderCart();
    };

    document.querySelectorAll('.fnb-cat-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const cat = btn.dataset.fnbCat;
            document.querySelectorAll('.fnb-cat-btn').forEach(b => {
                const active = b.dataset.fnbCat === cat;
                b.classList.toggle('bg-blue-800', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('bg-slate-100', !active);
                b.classList.toggle('text-slate-700', !active);
            });
            document.querySelectorAll('.pos-fnb-card').forEach(card => {
                card.classList.toggle('hidden', cat !== 'Semua' && card.dataset.itemCat !== cat);
            });
        });
    });

    window.posUpdateFnb = function (id, name, price, stock, delta) {
        const cur = fnbCart.get(id) || { id, name, price, stock, qty: 0 };
        cur.qty = Math.max(0, Math.min(stock, cur.qty + delta));
        if (cur.qty === 0) fnbCart.delete(id);
        else fnbCart.set(id, cur);
        const label = document.getElementById('fnb-qty-' + id);
        if (label) label.textContent = cur.qty;
        renderCart();
    };

    function renderCart() {
        hiddenEl.innerHTML = '';
        formJadwalEl.value = selectEl.value;

        let ticketSub = 0;
        const codes = [];
        selectedSeats.forEach((s) => {
            ticketSub += s.price;
            codes.push(s.seat_code);
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'seat_codes[]';
            inp.value = s.seat_code;
            hiddenEl.appendChild(inp);
        });

        let fnbSub = 0;
        const fnbListEl = document.getElementById('cart-fnb-list');
        fnbListEl.innerHTML = '';
        let fnbIdx = 0;
        fnbCart.forEach((item) => {
            const sub = item.price * item.qty;
            fnbSub += sub;
            fnbListEl.innerHTML += `<div class="flex justify-between"><span>${item.name} x${item.qty}</span><span class="font-code">${formatRp(sub)}</span></div>`;
            const i1 = document.createElement('input');
            i1.type = 'hidden'; i1.name = `fnb_items[${fnbIdx}][id_makanan]`; i1.value = item.id;
            const i2 = document.createElement('input');
            i2.type = 'hidden'; i2.name = `fnb_items[${fnbIdx}][jumlah]`; i2.value = item.qty;
            hiddenEl.appendChild(i1); hiddenEl.appendChild(i2);
            fnbIdx++;
        });

        const grand = ticketSub + fnbSub;
        lastGrandTotal = grand;
        const paid = Math.max(0, parseInt(document.getElementById('pos-uang-dibayar').value || '0', 10));

        document.getElementById('cart-seats-label').textContent = codes.length ? codes.join(', ') : '-';
        document.getElementById('cart-tickets-subtotal').textContent = formatRp(ticketSub);
        document.getElementById('cart-fnb-subtotal').textContent = formatRp(fnbSub);
        document.getElementById('cart-grand-total').textContent = formatRp(grand);
        document.getElementById('pos-kembalian').textContent = formatRp(Math.max(0, paid - grand));
    }

    async function loadSeatMap() {
        const jadwalId = selectEl.value;
        if (!jadwalId) {
            selectedSeats.clear();
            gridEl.innerHTML = '<p class="py-6 text-center text-sm text-slate-600">Mode transaksi F&amp;B saja (tanpa tiket kursi).</p>';
            renderCart();
            return;
        }

        const res = await fetch(`/api/showtimes/${jadwalId}/seats`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();

        const newSelected = new Map();
        const rows = {};
        data.seats.forEach(seat => {
            if (!rows[seat.row_label]) rows[seat.row_label] = [];
            rows[seat.row_label].push(seat);
            if (seat.status === 'locked_by_me') newSelected.set(seat.seat_code, seat);
        });
        selectedSeats = newSelected;

        let html = '<div class="space-y-2 inline-block min-w-full">';
        Object.keys(rows).forEach(rowLabel => {
            html += `<div class="flex items-center justify-center gap-1.5"><span class="font-code w-6 text-xs font-bold text-slate-600">${rowLabel}</span>`;
            rows[rowLabel].forEach(seat => {
                let cls = 'border border-blue-700 bg-white text-blue-900 hover:bg-blue-50 cursor-pointer';
                let disabled = '';
                if (seat.status === 'locked_by_me') {
                    cls = 'bg-amber-700 text-white border-2 border-amber-900 ring-2 ring-amber-300 cursor-pointer';
                } else if (seat.status === 'locked_by_other') {
                    cls = 'bg-purple-700 text-white border border-purple-900 cursor-not-allowed opacity-90';
                    disabled = 'disabled';
                } else if (seat.status === 'sold') {
                    cls = 'bg-slate-300 text-slate-700 border border-slate-400 line-through cursor-not-allowed';
                    disabled = 'disabled';
                }
                html += `<button type="button" ${disabled} data-seat-code="${seat.seat_code}" data-status="${seat.status}"
                            aria-label="Kursi ${seat.seat_code}, status ${seat.status}, harga ${formatRp(seat.price)}"
                            title="${seat.seat_code} - ${formatRp(seat.price)}"
                            class="seat-btn font-code h-9 min-w-[38px] rounded-md text-[11px] font-semibold transition ${cls}">${seat.seat_code}</button>`;
            });
            html += '</div>';
        });
        html += '</div>';
        gridEl.innerHTML = html;

        gridEl.querySelectorAll('.seat-btn:not([disabled])').forEach(btn => {
            btn.addEventListener('click', () => toggleSeat(jadwalId, btn.dataset.seatCode, btn.dataset.status));
        });

        renderCart();
    }

    async function toggleSeat(jadwalId, seatCode, status) {
        const method = status === 'locked_by_me' ? 'DELETE' : 'POST';
        const res = await fetch(`/api/showtimes/${jadwalId}/seats/${encodeURIComponent(seatCode)}/lock`, {
            method,
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            alert(err.message || 'Gagal mengubah status kunci kursi.');
        }
        await loadSeatMap();
    }

    selectEl.addEventListener('change', () => {
        selectedSeats.clear();
        loadSeatMap();
    });
    document.getElementById('pos-uang-dibayar').addEventListener('input', renderCart);

    loadSeatMap();
    setInterval(loadSeatMap, 7000);
})();
</script>
@endpush
