<div class="space-y-6">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Pane: Auditorium Seat Map + F&B --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Auditorium Stage Card --}}
            <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-base font-bold text-white">Auditorium &amp; Pemilihan Kursi</h2>
                        <p class="text-xs text-slate-400">Klik kursi untuk mengunci sementara 5 menit sebelum checkout SP/Trigger</p>
                    </div>
                    <select id="pos-showtime-select" aria-label="Pilih jadwal tayang"
                            class="cine-input px-3.5 py-2 text-sm font-medium max-w-full">
                        <option value="">-- Hanya F&amp;B (Tanpa Tiket) --</option>
                        @foreach($showtimes as $st)
                            <option value="{{ $st->id_jadwal }}" {{ $loop->first ? 'selected' : '' }}>
                                {{ $st->movie?->judul }} | {{ $st->studio }} ({{ $st->jam_tayang->format('d/m H:i') }}) · Sisa {{ $st->stok_kursi }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Recessed Dark Auditorium Stage --}}
                <div class="rounded-2xl border border-[#1E2638] bg-[#0B0D14] px-4 py-6 sm:px-6">
                    {{-- Curved Luminous Cinema Screen --}}
                    <div class="mx-auto max-w-md mb-7 text-center">
                        <div class="cinema-screen w-full"></div>
                        <p class="font-code mt-2.5 text-[10px] font-semibold tracking-[0.28em] text-slate-400 uppercase">Layar Auditorium</p>
                    </div>

                    <div id="pos-seat-grid" class="overflow-x-auto pb-2">
                        <p class="py-8 text-center text-sm text-slate-400">Memuat denah kursi auditorium...</p>
                    </div>

                    {{-- Legenda Kursi --}}
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-5 border-t border-[#1D2436] pt-4 text-xs text-slate-300">
                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-3.5 rounded-t-md border border-[#3B4B70] bg-[#151C2E]"></span> Tersedia</span>
                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-3.5 rounded-t-md bg-[#E5A93C] ring-2 ring-[#E5A93C]/40"></span> Dipilih Saya</span>
                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-3.5 rounded-t-md bg-violet-600"></span> Dikunci Lain</span>
                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-3.5 rounded-t-md bg-[#1F2536] border border-[#2D354B] opacity-60"></span> Terjual</span>
                    </div>
                </div>
            </div>

            {{-- Concession F&B Counter --}}
            <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-white">Concession F&amp;B</h2>
                        <p class="text-xs text-slate-400">Stok tervalidasi otomatis oleh Trigger DB</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5" id="pos-fnb-filters">
                        @foreach(['Semua', 'Makanan', 'Minuman', 'Snack', 'Combo'] as $kat)
                            <button type="button" data-fnb-cat="{{ $kat }}"
                                    class="fnb-cat-btn rounded-lg px-2.5 py-1 text-xs font-semibold transition cursor-pointer {{ $kat === 'Semua' ? 'bg-[#E5A93C] text-[#0B0D14]' : 'bg-[#1A2030] text-slate-300 hover:bg-[#232B40]' }}">
                                {{ $kat }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3" id="pos-fnb-grid">
                    @foreach($fnbItems as $item)
                        <div data-item-cat="{{ $item->kategori }}" class="pos-fnb-card flex flex-col justify-between rounded-xl border border-[#252E44] bg-[#171C2B] p-4 hover:border-[#E5A93C]/50 transition">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded bg-[#222B42] px-2 py-0.5 text-[11px] font-semibold text-slate-300">{{ $item->kategori }}</span>
                                    <span class="font-code text-xs {{ $item->stok <= 10 ? 'text-red-400 font-bold' : 'text-slate-400' }}">
                                        Stok {{ $item->stok }}
                                    </span>
                                </div>
                                <p class="mt-2.5 text-sm font-bold text-white">{{ $item->nama }}</p>
                                <p class="font-code mt-1 text-sm font-bold text-[#E5A93C]">Rp {{ number_format($item->harga, 0, ',', '.') }}</p>
                            </div>
                            <div class="mt-4 flex items-center justify-between gap-2">
                                <button type="button" aria-label="Kurangi {{ $item->nama }}"
                                        onclick="posUpdateFnb({{ $item->id_makanan }}, '{{ addslashes($item->nama) }}', {{ $item->harga }}, {{ $item->stok }}, -1)"
                                        class="h-9 w-9 rounded-lg border border-[#303C58] bg-[#101420] text-sm font-bold text-slate-200 hover:border-slate-400 cursor-pointer">-</button>
                                <span id="fnb-qty-{{ $item->id_makanan }}" class="font-code text-sm font-bold text-white">0</span>
                                <button type="button" aria-label="Tambah {{ $item->nama }}"
                                        onclick="posUpdateFnb({{ $item->id_makanan }}, '{{ addslashes($item->nama) }}', {{ $item->harga }}, {{ $item->stok }}, 1)"
                                        class="h-9 w-9 rounded-lg bg-[#E5A93C] text-sm font-extrabold text-[#0B0D14] hover:bg-[#F0BC56] cursor-pointer">+</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Pane: Perforated Ticket-Stub POS Cart --}}
        <div class="lg:col-span-4">
            <form method="POST" action="{{ route('admin.pos.checkout') }}" id="pos-checkout-form"
                  class="sticky top-20 overflow-hidden rounded-2xl border border-[#2C3752] bg-[#131722] p-5 space-y-4">
                @csrf
                <input type="hidden" name="id_jadwal" id="form-id-jadwal">
                <div id="form-hidden-inputs"></div>

                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-code text-[11px] font-semibold tracking-wider text-[#E5A93C] uppercase">Box Office Ticket</p>
                        <h2 class="text-base font-bold text-white">Keranjang POS Kasir</h2>
                    </div>
                    <span class="font-code rounded-md bg-[#1C2336] px-2 py-1 text-[11px] text-slate-300 border border-[#2C3752]">SP + Trigger</span>
                </div>

                <div>
                    <label for="pos-pelanggan" class="block text-xs font-semibold text-slate-300">Pelanggan</label>
                    <select id="pos-pelanggan" name="id_pelanggan" class="cine-input mt-1 w-full px-3 py-2 text-sm">
                        <option value="">-- Walk-In Customer --</option>
                        @foreach($pelangganList as $pl)
                            <option value="{{ $pl->id_pelanggan }}">{{ $pl->nama }} ({{ $pl->no_hp }})</option>
                        @endforeach
                    </select>
                    <input type="text" name="customer_name" placeholder="Nama Walk-In (opsional)"
                           class="cine-input mt-2 w-full px-3 py-1.5 text-xs">
                </div>

                <div class="ticket-divider pt-4 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Kursi Dipilih</span>
                        <span id="cart-seats-label" class="font-code font-bold text-[#F0BC56]">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Subtotal Tiket</span>
                        <span id="cart-tickets-subtotal" class="font-code font-semibold text-slate-200">Rp 0</span>
                    </div>
                    <div id="cart-fnb-list" class="space-y-1 pt-1 text-slate-300"></div>
                    <div class="flex justify-between border-t border-[#232C42] pt-2">
                        <span class="text-slate-400">Subtotal F&amp;B</span>
                        <span id="cart-fnb-subtotal" class="font-code font-semibold text-slate-200">Rp 0</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="pos-metode" class="block text-xs font-semibold text-slate-300">Metode Bayar</label>
                        <select name="metode_bayar" id="pos-metode" class="cine-input mt-1 w-full px-2.5 py-2 text-sm">
                            <option value="Tunai">Tunai</option>
                            <option value="QRIS">QRIS</option>
                            <option value="Transfer">Transfer</option>
                            <option value="Kartu">Kartu</option>
                        </select>
                    </div>
                    <div>
                        <label for="pos-status" class="block text-xs font-semibold text-slate-300">Status</label>
                        <select id="pos-status" name="status_bayar" class="cine-input mt-1 w-full px-2.5 py-2 text-sm">
                            <option value="Lunas">Lunas</option>
                            <option value="Pending">Pending</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="pos-uang-dibayar" class="block text-xs font-semibold text-slate-300">Uang Dibayar (Tunai)</label>
                    <input type="number" name="uang_dibayar" id="pos-uang-dibayar" value="0" min="0"
                           class="cine-input font-code mt-1 w-full px-3 py-2 text-sm">
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button type="button" onclick="posQuickCash('exact')" class="rounded-md border border-[#303C58] bg-[#192033] px-2.5 py-1 text-[11px] font-semibold text-slate-200 hover:border-[#E5A93C] cursor-pointer">Uang Pas</button>
                        <button type="button" onclick="posQuickCash(50000)" class="font-code rounded-md border border-[#303C58] bg-[#192033] px-2.5 py-1 text-[11px] font-semibold text-slate-200 hover:border-[#E5A93C] cursor-pointer">50rb</button>
                        <button type="button" onclick="posQuickCash(100000)" class="font-code rounded-md border border-[#303C58] bg-[#192033] px-2.5 py-1 text-[11px] font-semibold text-slate-200 hover:border-[#E5A93C] cursor-pointer">100rb</button>
                        <button type="button" onclick="posQuickCash(200000)" class="font-code rounded-md border border-[#303C58] bg-[#192033] px-2.5 py-1 text-[11px] font-semibold text-slate-200 hover:border-[#E5A93C] cursor-pointer">200rb</button>
                    </div>
                    <p class="mt-2 flex justify-between text-xs text-slate-400">
                        <span>Kembalian</span>
                        <span id="pos-kembalian" class="font-code font-bold text-emerald-400">Rp 0</span>
                    </p>
                </div>

                <div class="ticket-divider pt-4 flex items-center justify-between">
                    <span class="text-sm font-bold text-slate-200">Total Tagihan</span>
                    <span id="cart-grand-total" class="font-code text-2xl font-extrabold text-[#E5A93C]">Rp 0</span>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-[#E5A93C] px-4 py-3 text-sm font-extrabold text-[#0B0D14] hover:bg-[#F0BC56] transition cursor-pointer">
                    Proses Transaksi &amp; Terbitkan Tiket
                </button>
            </form>
        </div>
    </div>

    {{-- Okupansi Studio Live --}}
    <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-bold text-white">Okupansi Studio Live</h3>
            <span class="text-xs text-slate-400">Real-time dari tabel tiket &amp; jadwal_tayang</span>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($occupancyRows as $occ)
                <div class="rounded-xl border border-[#252E44] bg-[#171C2B] p-3.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-white truncate">{{ $occ->judul }}</span>
                        <span class="font-code font-bold text-[#E5A93C]">{{ number_format((float) $occ->okupansi_persen, 1) }}%</span>
                    </div>
                    <p class="mt-1 text-slate-400">{{ $occ->studio }} · {{ \Carbon\Carbon::parse($occ->jam_tayang)->format('d/m H:i') }} · Sisa {{ $occ->stok_kursi }}</p>
                    <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-[#252E44]">
                        <div class="h-full bg-[#E5A93C]" style="width: {{ min(100, max(0, (float) $occ->okupansi_persen)) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Daftar Transaksi Terakhir --}}
    <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-bold text-white">Riwayat Transaksi &amp; Manajemen Pesanan</h3>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="context" value="pos">
                <input type="text" name="order_q" value="{{ $orderSearch }}" placeholder="Cari ID order / pelanggan..."
                       class="cine-input px-3 py-1.5 text-xs">
                <select name="order_status" aria-label="Filter status pesanan" class="cine-input px-2.5 py-1.5 text-xs">
                    <option value="">Semua Status</option>
                    @foreach(['Lunas', 'Pending', 'Dibatalkan'] as $st)
                        <option value="{{ $st }}" {{ $orderStatus === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-[#E5A93C] px-3 py-1.5 text-xs font-bold text-[#0B0D14] hover:bg-[#F0BC56] cursor-pointer">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#232C42] text-left text-xs">
                <thead class="bg-[#0E121D] text-slate-400 uppercase">
                    <tr>
                        <th class="px-3 py-3 font-semibold">Order</th>
                        <th class="px-3 py-3 font-semibold">Pelanggan</th>
                        <th class="px-3 py-3 font-semibold">Tiket &amp; Kursi</th>
                        <th class="px-3 py-3 font-semibold">F&amp;B</th>
                        <th class="px-3 py-3 font-semibold">Total</th>
                        <th class="px-3 py-3 font-semibold">Status</th>
                        <th class="px-3 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1E263A]">
                    @forelse($recentOrders as $order)
                        <tr class="hover:bg-[#192032]/70 transition">
                            <td class="px-3 py-3 font-code font-bold text-white">{{ $order->order_code }}</td>
                            <td class="px-3 py-3 text-slate-200">{{ $order->pelanggan?->nama ?? '-' }}</td>
                            <td class="px-3 py-3 text-slate-300">
                                @if($order->tiket->isNotEmpty())
                                    <span class="font-semibold text-white">{{ $order->tiket->first()->jadwal?->movie?->judul }}</span>
                                    <span class="font-code text-[#E5A93C]">({{ $order->tiket->pluck('kursi')->join(', ') }})</span>
                                @else
                                    <span class="text-slate-400">Hanya F&amp;B</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-300">
                                {{ $order->detailMakanan->map(fn($d) => ($d->makanan?->nama ?? 'Item') . ' x' . $d->jumlah)->join(', ') ?: '-' }}
                            </td>
                            <td class="px-3 py-3 font-code font-bold text-white">Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</td>
                            <td class="px-3 py-3">
                                @php
                                    $badge = match($order->status_bayar) {
                                        'Lunas' => 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30',
                                        'Pending' => 'bg-[#E5A93C]/15 text-[#F0BC56] border border-[#E5A93C]/30',
                                        default => 'bg-red-500/15 text-red-300 border border-red-500/30',
                                    };
                                @endphp
                                <span class="rounded-md px-2 py-0.5 font-semibold {{ $badge }}">{{ $order->status_bayar }}</span>
                            </td>
                            <td class="px-3 py-3 flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('orders.receipt', $order->id_pesanan) }}"
                                   class="rounded-md border border-[#303C58] px-2.5 py-1 font-semibold text-slate-200 hover:border-[#E5A93C] hover:text-[#E5A93C]">Struk</a>

                                @if($order->status_bayar === 'Pending')
                                    <form method="POST" action="{{ route('admin.pos.orders.pay', $order->id_pesanan) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="metode_bayar" value="{{ $order->metode_bayar }}">
                                        <button type="submit" class="rounded-md bg-emerald-600 px-2.5 py-1 font-semibold text-white hover:bg-emerald-500 cursor-pointer">Lunasi</button>
                                    </form>
                                @endif

                                @if($order->status_bayar !== 'Dibatalkan')
                                    <form method="POST" action="{{ route('admin.pos.orders.cancel', $order->id_pesanan) }}"
                                          onsubmit="return confirm('Batalkan pesanan ini? Kursi & stok F&B akan dipulihkan oleh Trigger AFTER DELETE.')" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-md bg-red-600/90 px-2.5 py-1 font-semibold text-white hover:bg-red-500 cursor-pointer">Batal</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-8 text-center text-slate-400">Belum ada transaksi.</td></tr>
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
                b.classList.toggle('bg-[#E5A93C]', active);
                b.classList.toggle('text-[#0B0D14]', active);
                b.classList.toggle('bg-[#1A2030]', !active);
                b.classList.toggle('text-slate-300', !active);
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
            gridEl.innerHTML = '<p class="py-6 text-center text-sm text-slate-400">Mode transaksi F&amp;B saja (tanpa tiket kursi).</p>';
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

        let html = '<div class="space-y-2.5 inline-block min-w-full">';
        Object.keys(rows).forEach(rowLabel => {
            html += `<div class="flex items-center justify-center gap-2"><span class="font-code w-5 text-center text-xs font-bold text-slate-500">${rowLabel}</span>`;
            rows[rowLabel].forEach((seat, idx) => {
                if (idx === Math.floor(rows[rowLabel].length / 2)) {
                    html += '<span class="w-4" aria-hidden="true"></span>';
                }
                let cls = 'border border-[#3B4B70] bg-[#151C2E] text-slate-200 hover:border-[#E5A93C] hover:text-[#E5A93C] cursor-pointer';
                let disabled = '';
                if (seat.status === 'locked_by_me') {
                    cls = 'bg-[#E5A93C] text-[#0B0D14] border border-[#F5CB74] ring-2 ring-[#E5A93C]/40 font-bold cursor-pointer';
                } else if (seat.status === 'locked_by_other') {
                    cls = 'bg-violet-600 text-white border border-violet-400 cursor-not-allowed opacity-90';
                    disabled = 'disabled';
                } else if (seat.status === 'sold') {
                    cls = 'bg-[#1A2030] text-slate-500 border border-[#252E44] line-through cursor-not-allowed opacity-65';
                    disabled = 'disabled';
                }
                html += `<button type="button" ${disabled} data-seat-code="${seat.seat_code}" data-status="${seat.status}"
                            aria-label="Kursi ${seat.seat_code}, status ${seat.status}, harga ${formatRp(seat.price)}"
                            title="${seat.seat_code} - ${formatRp(seat.price)}"
                            class="seat-btn cine-seat font-code h-9 min-w-[40px] text-[11px] font-semibold ${cls}">${seat.seat_code}</button>`;
            });
            html += `<span class="font-code w-5 text-center text-xs font-bold text-slate-500">${rowLabel}</span></div>`;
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
