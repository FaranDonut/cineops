@extends('layouts.app')

@section('title', $jadwal->movie?->judul . ' | Pilih Kursi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('buyer.browse') }}" class="text-xs font-semibold text-blue-800 hover:underline">&larr; Kembali ke Jadwal Film</a>
            <h1 class="font-code mt-1 text-xl font-bold text-slate-900">{{ $jadwal->movie?->judul }}</h1>
            <p class="text-sm text-slate-600">{{ $jadwal->studio }} · {{ $jadwal->jam_tayang->format('d M Y, H:i') }} · Rp {{ number_format($jadwal->harga_tiket, 0, ',', '.') }}/kursi</p>
        </div>
        <div id="buyer-lock-countdown" class="hidden rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 font-code text-xs font-bold text-amber-950">
            Kunci kursi aktif: <span id="buyer-timer-text">05:00</span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex flex-wrap items-center gap-4 text-xs text-slate-700">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded border border-blue-700 bg-white"></span> Tersedia</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded bg-amber-700 ring-2 ring-amber-300"></span> Dipilih Saya</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded bg-purple-700"></span> Dikunci Sementara</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded bg-slate-300 border border-slate-400"></span> Terjual (dicoret)</span>
                </div>

                <div class="mb-5 rounded-lg bg-slate-800 py-1.5 text-center font-code text-[11px] font-semibold tracking-widest text-slate-100 uppercase">
                    LAYAR BIOSKOP
                </div>

                <div id="buyer-seat-grid" class="overflow-x-auto pb-2">
                    <p class="py-8 text-center text-sm text-slate-600">Memuat denah kursi...</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-code mb-3 text-base font-bold text-slate-900">Tambah Makanan &amp; Minuman (Opsional)</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3">
                    @foreach($fnbItems as $item)
                        <div class="flex flex-col justify-between rounded-xl border border-slate-200 p-3.5">
                            <div>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $item->kategori }}</span>
                                <p class="mt-2 text-sm font-semibold text-slate-900">{{ $item->nama }}</p>
                                <p class="font-code mt-1 text-sm font-bold text-blue-800">Rp {{ number_format($item->harga, 0, ',', '.') }}</p>
                            </div>
                            <div class="mt-3 flex items-center justify-between gap-2">
                                <button type="button" aria-label="Kurangi {{ $item->nama }}" onclick="buyerUpdateFnb({{ $item->id_makanan }}, '{{ addslashes($item->nama) }}', {{ $item->harga }}, {{ $item->stok }}, -1)"
                                        class="h-9 w-9 rounded-lg border border-slate-300 text-sm font-bold hover:bg-slate-100 cursor-pointer">-</button>
                                <span id="buyer-fnb-qty-{{ $item->id_makanan }}" class="font-code text-sm font-bold">0</span>
                                <button type="button" aria-label="Tambah {{ $item->nama }}" onclick="buyerUpdateFnb({{ $item->id_makanan }}, '{{ addslashes($item->nama) }}', {{ $item->harga }}, {{ $item->stok }}, 1)"
                                        class="h-9 w-9 rounded-lg bg-blue-800 text-sm font-bold text-white hover:bg-blue-900 cursor-pointer">+</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="lg:col-span-4">
            <form method="POST" action="{{ route('buyer.checkout') }}" class="sticky top-20 rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                @csrf
                <input type="hidden" name="id_jadwal" value="{{ $jadwal->id_jadwal }}">
                <div id="buyer-hidden-inputs"></div>

                <h2 class="font-code border-b border-slate-100 pb-3 text-base font-bold text-slate-900">Ringkasan Pesanan</h2>

                <div class="space-y-2 rounded-xl bg-slate-50 p-3 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-600">Kursi Dipilih:</span>
                        <span id="buyer-seats-label" class="font-code font-bold text-slate-900">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Subtotal Tiket:</span>
                        <span id="buyer-ticket-sub" class="font-code font-semibold">Rp 0</span>
                    </div>
                    <div id="buyer-fnb-list" class="space-y-1 border-t border-slate-200 pt-2"></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2">
                        <span class="text-slate-600">Subtotal F&amp;B:</span>
                        <span id="buyer-fnb-sub" class="font-code font-semibold">Rp 0</span>
                    </div>
                </div>

                <div>
                    <label for="buyer-metode" class="block text-xs font-semibold text-slate-700">Metode Pembayaran</label>
                    <select id="buyer-metode" name="metode_bayar" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="QRIS">QRIS (Instan)</option>
                        <option value="Transfer">Transfer Bank</option>
                        <option value="Kartu">Kartu Debit / Kredit</option>
                    </select>
                </div>

                <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                    <span class="text-sm font-bold text-slate-900">Total Bayar</span>
                    <span id="buyer-grand-total" class="font-code text-xl font-bold text-blue-800">Rp 0</span>
                </div>

                <button type="submit" id="buyer-submit-btn" disabled
                        class="w-full rounded-xl bg-amber-700 px-4 py-3 text-sm font-bold text-white hover:bg-amber-800 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer">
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

        let html = '<div class="space-y-2 inline-block min-w-full">';
        Object.keys(rows).forEach(r => {
            html += `<div class="flex items-center justify-center gap-1.5"><span class="font-code w-6 text-xs font-bold text-slate-600">${r}</span>`;
            rows[r].forEach(s => {
                let cls = 'border border-blue-700 bg-white text-blue-900 hover:bg-blue-50 cursor-pointer';
                let dis = '';
                if (s.status === 'locked_by_me') cls = 'bg-amber-700 text-white border-2 border-amber-900 ring-2 ring-amber-300 cursor-pointer';
                else if (s.status === 'locked_by_other') { cls = 'bg-purple-700 text-white cursor-not-allowed opacity-90'; dis = 'disabled'; }
                else if (s.status === 'sold') { cls = 'bg-slate-300 text-slate-700 border border-slate-400 line-through cursor-not-allowed'; dis = 'disabled'; }
                html += `<button type="button" ${dis} data-code="${s.seat_code}" data-status="${s.status}"
                            aria-label="Kursi ${s.seat_code}, status ${s.status}, harga ${formatRp(s.price)}"
                            title="${s.seat_code} - ${formatRp(s.price)}"
                            class="b-seat font-code h-9 min-w-[38px] rounded-md text-[11px] font-semibold transition ${cls}">${s.seat_code}</button>`;
            });
            html += '</div>';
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
