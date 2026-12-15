@extends('layouts.app')

@section('title', 'Pesanan & E-Tiket Saya | CineOps')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-white">Riwayat Pesanan &amp; E-Tiket Saya</h1>
            <p class="text-sm text-slate-400">Menampilkan transaksi milik {{ \App\Support\PosSession::name() }}</p>
        </div>
        <a href="{{ route('buyer.browse') }}" class="rounded-xl bg-[#E5A93C] px-4 py-2.5 text-sm font-extrabold text-[#0B0D14] hover:bg-[#F0BC56] transition">
            Pesan Tiket Baru
        </a>
    </div>

    <div class="space-y-4">
        @forelse($orders as $order)
            <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 flex flex-wrap items-center justify-between gap-4 hover:border-[#E5A93C]/50 transition">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2.5">
                        <span class="font-code text-sm font-bold text-white">{{ $order->order_code }}</span>
                        <span class="rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $order->status_bayar === 'Lunas' ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-[#E5A93C]/15 text-[#F0BC56] border border-[#E5A93C]/30' }}">
                            {{ $order->status_bayar }}
                        </span>
                    </div>
                    <p class="text-base font-bold text-white">
                        {{ $order->tiket->first()?->jadwal?->movie?->judul ?? 'Pesanan F&B' }}
                        @if($order->tiket->isNotEmpty())
                            · Kursi <span class="font-code text-[#E5A93C]">{{ $order->tiket->pluck('kursi')->join(', ') }}</span>
                        @endif
                    </p>
                    <p class="text-xs text-slate-400">{{ $order->tanggal_pesan?->format('d M Y H:i') }} · {{ $order->metode_bayar }}</p>
                </div>

                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <p class="text-xs text-slate-400">Total Bayar</p>
                        <p class="font-code text-lg font-extrabold text-[#E5A93C]">Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</p>
                    </div>
                    <a href="{{ route('orders.receipt', $order->id_pesanan) }}"
                       class="rounded-xl border border-[#E5A93C]/50 bg-[#1A2030] px-4 py-2 text-xs font-bold text-[#F0BC56] hover:bg-[#E5A93C] hover:text-[#0B0D14] transition">
                        Buka E-Tiket
                    </a>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-10 text-center text-sm text-slate-400">
                Belum ada riwayat pesanan.
            </div>
        @endforelse
    </div>
</div>
@endsection
