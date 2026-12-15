@extends('layouts.app')

@section('title', 'Struk & E-Tiket ' . $pesanan->order_code)

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="no-print flex items-center justify-between">
        <a href="{{ \App\Support\PosSession::isKasir() ? route('admin.dashboard', ['context' => 'pos']) : route('buyer.orders') }}"
           class="text-sm font-semibold text-[#E5A93C] hover:underline">&larr; Kembali</a>
        <button type="button" onclick="window.print()"
                class="rounded-xl bg-[#E5A93C] px-4 py-2 text-sm font-extrabold text-[#0B0D14] hover:bg-[#F0BC56] cursor-pointer">
            Cetak Struk / E-Tiket
        </button>
    </div>

    <div class="print-light overflow-hidden rounded-3xl border border-[#2C3752] bg-[#131722] p-8 shadow-2xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="font-code text-xs font-bold tracking-widest text-[#E5A93C] uppercase">CineOps Box Office</p>
                <h1 class="mt-1 text-2xl font-extrabold text-white print-light">E-Tiket &amp; Struk Pembayaran</h1>
                <p class="mt-1 text-xs text-slate-400">{{ $pesanan->tanggal_pesan?->format('d M Y, H:i') }}</p>
            </div>
            <div class="text-right">
                <p class="font-code text-base font-bold text-[#E5A93C]">{{ $pesanan->order_code }}</p>
                <span class="mt-1 inline-block rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $pesanan->status_bayar === 'Lunas' ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-[#E5A93C]/15 text-[#F0BC56] border border-[#E5A93C]/30' }}">
                    {{ $pesanan->status_bayar }} ({{ $pesanan->metode_bayar }})
                </span>
            </div>
        </div>

        <div class="ticket-divider pt-5 text-xs text-slate-300">
            <p><strong class="text-white">Pelanggan:</strong> {{ $pesanan->pelanggan?->nama ?? '-' }} ({{ $pesanan->pelanggan?->no_hp ?? '-' }})</p>
        </div>

        @if($pesanan->tiket->isNotEmpty())
            <div class="space-y-3">
                <h2 class="font-code text-xs font-bold uppercase tracking-wider text-slate-400">E-Tiket Penayangan</h2>
                @foreach($pesanan->tiket as $tiket)
                    <div class="flex items-center justify-between rounded-2xl border border-[#2C3752] bg-[#0E121D] p-4">
                        <div>
                            <p class="text-base font-bold text-white">{{ $tiket->jadwal?->movie?->judul }}</p>
                            <p class="text-xs text-slate-400">{{ $tiket->jadwal?->studio }} · {{ $tiket->jadwal?->jam_tayang?->format('d M Y, H:i') }}</p>
                            <p class="font-code mt-1.5 text-xs font-bold text-[#E5A93C]">{{ $tiket->ticket_code }}</p>
                        </div>
                        <div class="text-right">
                            <span class="font-code inline-block rounded-xl bg-[#E5A93C] px-3.5 py-1.5 text-sm font-extrabold text-[#0B0D14]">{{ $tiket->kursi }}</span>
                            <p class="font-code mt-1.5 text-xs font-semibold text-slate-300">Rp {{ number_format((int) ($tiket->jadwal?->harga_tiket ?? 0), 0, ',', '.') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($pesanan->detailMakanan->isNotEmpty())
            <div class="space-y-2">
                <h2 class="font-code text-xs font-bold uppercase tracking-wider text-slate-400">Item Makanan &amp; Minuman</h2>
                <div class="divide-y divide-[#232C42] rounded-xl border border-[#262F45] bg-[#0E121D] text-xs">
                    @foreach($pesanan->detailMakanan as $d)
                        <div class="flex justify-between px-4 py-2.5 text-slate-200">
                            <span>{{ $d->makanan?->nama }} &times; {{ $d->jumlah }}</span>
                            <span class="font-code font-semibold">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="ticket-divider pt-5 space-y-2 text-xs">
            <div class="flex justify-between text-slate-400">
                <span>Subtotal Tiket</span>
                <span class="font-code text-slate-200">Rp {{ number_format($pesanan->subtotal_tiket, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-slate-400">
                <span>Subtotal F&amp;B</span>
                <span class="font-code text-slate-200">Rp {{ number_format($pesanan->subtotal_makanan, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between border-t border-[#232C42] pt-3 text-base font-extrabold text-white">
                <span>Total Bayar</span>
                <span class="font-code text-xl text-[#E5A93C]">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
