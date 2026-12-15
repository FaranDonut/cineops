@extends('layouts.app')

@section('title', $jadwal->movie?->judul . ' | Pilih Kursi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('buyer.browse') }}" class="text-xs font-semibold text-[#E5A93C] hover:underline">&larr; Kembali ke Jadwal Film</a>
            <h1 class="mt-1 text-2xl font-extrabold text-white">{{ $jadwal->movie?->judul }}</h1>
            <p class="text-sm text-slate-400">{{ $jadwal->studio }} · {{ $jadwal->jam_tayang->format('d M Y, H:i') }} · <span class="font-code text-[#F0BC56]">Rp {{ number_format($jadwal->harga_tiket, 0, ',', '.') }}/kursi</span></p>
        </div>
        <div id="buyer-lock-countdown" class="hidden rounded-xl border border-[#E5A93C]/50 bg-[#E5A93C]/15 px-4 py-2 font-code text-xs font-bold text-[#F0BC56]">
            Kunci kursi aktif: <span id="buyer-timer-text">05:00</span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 sm:p-6">
                <div class="rounded-2xl border border-[#1E2638] bg-[#0B0D14] px-4 py-6 sm:px-6">
                    <div class="mx-auto max-w-md mb-7 text-center">
                        <div class="cinema-screen w-full"></div>
                        <p class="font-code mt-2.5 text-[10px] font-semibold tracking-[0.28em] text-slate-400 uppercase">Layar Bioskop</p>
                    </div>

                    <div id="buyer-seat-grid" class="overflow-x-auto pb-2">
                        <p class="py-8 text-center text-sm text-slate-400">Memuat denah kursi auditorium...</p>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-center gap-5 border-t border-[#1D2436] pt-4 text-xs text-slate-300">
                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-3.5 rounded-t-md border border-[#3B4B70] bg-[#151C2E]"></span> Tersedia</span>
                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-3.5 rounded-t-md bg-[#E5A93C] ring-2 ring-[#E5A93C]/40"></span> Dipilih Saya</span>
                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-3.5 rounded-t-md bg-violet-600"></span> Dikunci Sementara</span>
                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-3.5 rounded-t-md bg-[#1F2536] border border-[#2D354B] opacity-60"></span> Terjual</span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 sm:p-6">
                <h2 class="mb-4 text-base font-bold text-white">Tambah Makanan &amp; Minuman (Opsional)</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3">
                    @foreach($fnbItems as $item)
                        <div class="flex flex-col justify-between rounded-xl border border-[#252E44] bg-[#171C2B] p-4">
                            <div>
                                <span class="rounded bg-[#222B42] px-2 py-0.5 text-[11px] font-semibold text-slate-300">{{ $item->kategori }}</span>
                                <p class="mt-2.5 text-sm font-bold text-white">{{ $item->nama }}</p>
                                <p class="font-code mt-1 text-sm font-bold text-[#E5A93C]">Rp {{ number_format($item->harga, 0, ',', '.') }}</p>
                            </div>
                            <div class="mt-4 flex items-center justify-between gap-2">
                                <button type="button" aria-label="Kurangi {{ $item->nama }}" onclick="buyerUpdateFnb({{ $item->id_makanan }}, '{{ addslashes($item->nama) }}', {{ $item->harga }}, {{ $item->stok }}, -1)"
                                        class="h-9 w-9 rounded-lg border border-[#303C58] bg-[#101420] text-sm font-bold text-slate-200 hover:border-slate-400 cursor-pointer">-</button>
                                <span id="buyer-fnb-qty-{{ $item->id_makanan }}" class="font-code text-sm font-bold text-white">0</span>
                                <button type="button" aria-label="Tambah {{ $item->nama }}" onclick="buyerUpdateFnb({{ $item->id_makanan }}, '{{ addslashes($item->nama) }}', {{ $item->harga }}, {{ $item->stok }}, 1)"
                                        class="h-9 w-9 rounded-lg bg-[#E5A93C] text-sm font-extrabold text-[#0B0D14] hover:bg-[#F0BC56] cursor-pointer">+</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="lg:col-span-4">
            <form method="POST" action="{{ route('buyer.checkout') }}" class="sticky top-20 overflow-hidden rounded-2xl border border-[#2C3752] bg-[#131722] p-5 space-y-4">
                @csrf
                <input type="hidden" name="id_jadwal" value="{{ $jadwal->id_jadwal }}">
                <div id="buyer-hidden-inputs"></div>

                <div>
                    <p class="font-code text-[11px] font-semibold tracking-wider text-[#E5A93C] uppercase">E-Ticket Checkout</p>
                    <h2 class="text-base font-bold text-white">Ringkasan Pesanan</h2>
                </div>

                <div class="ticket-divider pt-4 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Kursi Dipilih</span>
                        <span id="buyer-seats-label" class="font-code font-bold text-[#F0BC56]">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Subtotal Tiket</span>
                        <span id="buyer-ticket-sub" class="font-code font-semibold text-slate-200">Rp 0</span>
                    </div>
                    <div id="buyer-fnb-list" class="space-y-1 pt-1 text-slate-300"></div>
                    <div class="flex justify-between border-t border-[#232C42] pt-2">
                        <span class="text-slate-400">Subtotal F&amp;B</span>
                        <span id="buyer-fnb-sub" class="font-code font-semibold text-slate-200">Rp 0</span>
                    </div>
                </div>

                <div>
                    <label for="buyer-metode" class="block text-xs font-semibold text-slate-300">Metode Pembayaran</label>
                    <select id="buyer-metode" name="metode_bayar" class="cine-input mt-1 w-full px-3 py-2 text-sm">
                        <option value="QRIS">QRIS (Instan)</option>
                        <option value="Transfer">Transfer Bank</option>
                        <option value="Kartu">Kartu Debit / Kredit</option>
                    </select>
                </div>

                <div class="ticket-divider pt-4 flex items-center justify-between">
                    <span class="text-sm font-bold text-slate-200">Total Bayar</span>
                    <span id="buyer-grand-total" class="font-code text-2xl font-extrabold text-[#E5A93C]">Rp 0</span>
                </div>

                <button type="submit" id="buyer-submit-btn" disabled
                        class="w-full rounded-xl bg-[#E5A93C] px-4 py-3 text-sm font-extrabold text-[#0B0D14] hover:bg-[#F0BC56] disabled:opacity-45 disabled:cursor-not-allowed transition cursor-pointer">
                    Bayar &amp; Terbitkan E-Tiket
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const jadwalId = {{ $jadwal->id_jadwal }};
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const gridEl = document.getElementById('buyer-seat-grid');
    const hiddenEl = document.getElementById('buyer-hidden-inputs');
    let selectedSeats = new Map();
    let fnbCart = new Map();
    let minSecondsRemaining = 0;

    function formatRp(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    window.buyerUpdateFnb = function (id, name, price, stock, delta) {
        const cur = fnbCart.get(id) || { id, name, price, stock, qty: 0 };
        cur.qty = Math.max(0, Math.min(stock, cur.qty + delta));
        if (cur.qty === 0) fnbCart.delete(id);
        else fnbCart.set(id, cur);
        const el = document.getElementById('buyer-fnb-qty-' + id);
        if (el) el.textContent = cur.qty;
        renderCart();
    };

    function renderCart() {
        hiddenEl.innerHTML = '';
        let tSub = 0;
        const codes = [];
        selectedSeats.forEach(s => {
            tSub += s.price;
            codes.push(s.seat_code);
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'seat_codes[]';
            inp.value = s.seat_code;
            hiddenEl.appendChild(inp);
        });

        let fSub = 0;
        const fList = document.getElementById('buyer-fnb-list');
        fList.innerHTML = '';
        let idx = 0;
        fnbCart.forEach(item => {
            const sub = item.price * item.qty;
            fSub += sub;
            fList.innerHTML += `<div class="flex justify-between"><span>${item.name} x${item.qty}</span><span class="font-code">${formatRp(sub)}</span></div>`;
            const i1 = document.createElement('input');
            i1.type = 'hidden'; i1.name = `fnb_items[${idx}][id_makanan]`; i1.value = item.id;
            const i2 = document.createElement('input');
            i2.type = 'hidden'; i2.name = `fnb_items[${idx}][jumlah]`; i2.value = item.qty;
            hiddenEl.appendChild(i1); hiddenEl.appendChild(i2);
            idx++;
        });

        document.getElementById('buyer-seats-label').textContent = codes.length ? codes.join(', ') : '-';
        document.getElementById('buyer-ticket-sub').textContent = formatRp(tSub);
        document.getElementById('buyer-fnb-sub').textContent = formatRp(fSub);
        document.getElementById('buyer-grand-total').textContent = formatRp(tSub + fSub);
        document.getElementById('buyer-submit-btn').disabled = selectedSeats.size === 0;
    }

    async function loadSeats() {
        const res = await fetch(`/api/showtimes/${jadwalId}/seats`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const nextSelected = new Map();
        const rows = {};
        minSecondsRemaining = 0;

        data.seats.forEach(s => {
            if (!rows[s.row_label]) rows[s.row_label] = [];
            rows[s.row_label].push(s);
            if (s.status === 'locked_by_me') {
                nextSelected.set(s.seat_code, s);
                if (minSecondsRemaining === 0 || s.seconds_remaining < minSecondsRemaining) {
                    minSecondsRemaining = s.seconds_remaining;
                }
            }
        });
        selectedSeats = nextSelected;

        let html = '<div class="space-y-2.5 inline-block min-w-full">';
        Object.keys(rows).forEach(r => {
            html += `<div class="flex items-center justify-center gap-2"><span class="font-code w-5 text-center text-xs font-bold text-slate-500">${r}</span>`;
            rows[r].forEach((s, idx) => {
                if (idx === Math.floor(rows[r].length / 2)) {
                    html += '<span class="w-4" aria-hidden="true"></span>';
                }
                let cls = 'border border-[#3B4B70] bg-[#151C2E] text-slate-200 hover:border-[#E5A93C] hover:text-[#E5A93C] cursor-pointer';
                let dis = '';
                if (s.status === 'locked_by_me') cls = 'bg-[#E5A93C] text-[#0B0D14] border border-[#F5CB74] ring-2 ring-[#E5A93C]/40 font-bold cursor-pointer';
                else if (s.status === 'locked_by_other') { cls = 'bg-violet-600 text-white border border-violet-400 cursor-not-allowed opacity-90'; dis = 'disabled'; }
                else if (s.status === 'sold') { cls = 'bg-[#1A2030] text-slate-500 border border-[#252E44] line-through cursor-not-allowed opacity-65'; dis = 'disabled'; }
                html += `<button type="button" ${dis} data-code="${s.seat_code}" data-status="${s.status}"
                            aria-label="Kursi ${s.seat_code}, status ${s.status}, harga ${formatRp(s.price)}"
                            title="${s.seat_code} - ${formatRp(s.price)}"
                            class="b-seat cine-seat font-code h-9 min-w-[40px] text-[11px] font-semibold ${cls}">${s.seat_code}</button>`;
            });
            html += `<span class="font-code w-5 text-center text-xs font-bold text-slate-500">${r}</span></div>`;
        });
        html += '</div>';
        gridEl.innerHTML = html;

        gridEl.querySelectorAll('.b-seat:not([disabled])').forEach(btn => {
            btn.addEventListener('click', async () => {
                const method = btn.dataset.status === 'locked_by_me' ? 'DELETE' : 'POST';
                const r = await fetch(`/api/showtimes/${jadwalId}/seats/${encodeURIComponent(btn.dataset.code)}/lock`, {
                    method,
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                });
                if (!r.ok) {
                    const e = await r.json().catch(() => ({}));
                    alert(e.message || 'Kursi tidak dapat dipilih.');
                }
                await loadSeats();
            });
        });

        const cdBox = document.getElementById('buyer-lock-countdown');
        cdBox.classList.toggle('hidden', !(selectedSeats.size > 0 && minSecondsRemaining > 0));
        renderCart();
    }

    setInterval(() => {
        if (minSecondsRemaining > 0) {
            minSecondsRemaining--;
            const m = String(Math.floor(minSecondsRemaining / 60)).padStart(2, '0');
            const s = String(minSecondsRemaining % 60).padStart(2, '0');
            document.getElementById('buyer-timer-text').textContent = `${m}:${s}`;
        }
    }, 1000);

    loadSeats();
    setInterval(loadSeats, 7000);
})();
</script>
@endpush
