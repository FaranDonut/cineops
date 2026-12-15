@extends('layouts.app')

@section('title', 'Struk & E-Tiket ' . $pesanan->order_code)

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="no-print flex items-center justify-between">
        <a href="{{ $user->isKasir() ? route('admin.dashboard', ['context' => 'pos']) : route('buyer.orders') }}"
           class="text-sm font-semibold text-blue-800 hover:underline">&larr; Kembali</a>
        <button type="button" onclick="window.print()"
                class="rounded-xl bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900 cursor-pointer">
            Cetak Struk / E-Tiket
        </button>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm space-y-6">
        <div class="flex flex-wrap items-start justify-between border-b border-dashed border-slate-300 pb-5">
            <div>
                <h1 class="font-code text-xl font-bold text-slate-900">CineOps POS: E-Tiket &amp; Struk</h1>
                <p class="text-xs text-slate-500">{{ $pesanan->cinema?->name ?? 'CineOps Bioskop' }} · {{ $pesanan->tanggal_pesan?->format('d M Y, H:i') }}</p>
            </div>
            <div class="text-right">
                <p class="font-code text-sm font-bold text-blue-800">{{ $pesanan->order_code }}</p>
                <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $pesanan->status_bayar === 'Lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">
                    {{ $pesanan->status_bayar }} ({{ $pesanan->metode_bayar }})
                </span>
            </div>
        </div>

        <div class="text-xs text-slate-600">
            <p><strong>Pelanggan:</strong> {{ $pesanan->pelanggan?->nama ?? '-' }} ({{ $pesanan->pelanggan?->no_hp ?? '-' }})</p>
        </div>

        @if($pesanan->tiket->isNotEmpty())
            <div class="space-y-3">
                <h2 class="font-code text-xs font-bold uppercase tracking-wider text-slate-500">E-Tiket Penayangan</h2>
                @foreach($pesanan->tiket as $tiket)
                    <div class="flex items-center justify-between rounded-xl border border-blue-200 bg-blue-50/50 p-4">
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ $tiket->jadwal?->movie?->judul }}</p>
                            <p class="text-xs text-slate-600">{{ $tiket->jadwal?->studio }} · {{ $tiket->jadwal?->jam_tayang?->format('d M Y, H:i') }}</p>
                            <p class="font-code mt-1 text-xs font-bold text-blue-800">Kode Tiket: {{ $tiket->ticket_code }}</p>
                            <span class="mt-1 inline-block rounded px-2 py-0.5 text-[11px] font-semibold {{ $tiket->status === 'used' ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $tiket->status === 'used' ? 'Sudah Check-In' : 'Siap Check-In Gate' }}
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="font-code inline-block rounded-lg bg-blue-800 px-3 py-1.5 text-sm font-bold text-white">{{ $tiket->kursi }}</span>
                            <p class="font-code mt-1 text-xs font-semibold text-slate-700">Rp {{ number_format($tiket->harga_kursi, 0, ',', '.') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($pesanan->detailMakanan->isNotEmpty())
            <div class="space-y-2">
                <h2 class="font-code text-xs font-bold uppercase tracking-wider text-slate-500">Item Makanan &amp; Minuman</h2>
                <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 text-xs">
                    @foreach($pesanan->detailMakanan as $d)
                        <div class="flex justify-between px-4 py-2.5">
                            <span>{{ $d->makanan?->nama }} &times; {{ $d->jumlah }}</span>
                            <span class="font-code font-semibold">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="space-y-1.5 border-t border-slate-200 pt-4 text-xs">
            <div class="flex justify-between text-slate-600">
                <span>Subtotal Tiket</span>
                <span class="font-code">Rp {{ number_format($pesanan->subtotal_tiket, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-slate-600">
                <span>Subtotal F&amp;B</span>
                <span class="font-code">Rp {{ number_format($pesanan->subtotal_makanan, 0, ',', '.') }}</span>
            </div>
            @if($pesanan->diskon > 0)
                <div class="flex justify-between text-emerald-700">
                    <span>Diskon</span>
                    <span class="font-code">-Rp {{ number_format($pesanan->diskon, 0, ',', '.') }}</span>
                </div>
            @endif
            @if($pesanan->pajak > 0)
                <div class="flex justify-between text-slate-600">
                    <span>Pajak</span>
                    <span class="font-code">Rp {{ number_format($pesanan->pajak, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900">
                <span>Total Bayar</span>
                <span class="font-code text-blue-800">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</span>
            </div>
            @if($pesanan->uang_dibayar > 0)
                <div class="flex justify-between text-slate-500">
                    <span>Dibayar / Kembalian</span>
                    <span class="font-code">Rp {{ number_format($pesanan->uang_dibayar, 0, ',', '.') }} / Rp {{ number_format($pesanan->kembalian, 0, ',', '.') }}</span>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
