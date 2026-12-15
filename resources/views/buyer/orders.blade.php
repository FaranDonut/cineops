@extends('layouts.app')

@section('title', 'Pesanan & E-Tiket Saya | CineOps')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-code text-xl font-bold text-slate-900">Riwayat Pesanan &amp; E-Tiket Saya</h1>
            <p class="text-sm text-slate-600">Menampilkan transaksi milik {{ \App\Support\PosSession::name() }}</p>
        </div>
        <a href="{{ route('buyer.browse') }}" class="rounded-xl bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">
            Pesan Tiket Baru
        </a>
    </div>

    <div class="space-y-4">
        @forelse($orders as $order)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="font-code text-sm font-bold text-slate-900">{{ $order->order_code }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status_bayar === 'Lunas' ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-950' }}">
                            {{ $order->status_bayar }}
                        </span>
                    </div>
                    <p class="text-sm font-semibold text-blue-900">
                        {{ $order->tiket->first()?->jadwal?->movie?->judul ?? 'Pesanan F&B' }}
                        @if($order->tiket->isNotEmpty())
                            · Kursi: <span class="font-code">{{ $order->tiket->pluck('kursi')->join(', ') }}</span>
                        @endif
                    </p>
                    <p class="text-xs text-slate-600">{{ $order->tanggal_pesan?->format('d M Y H:i') }} · {{ $order->metode_bayar }}</p>
                </div>

                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <p class="text-xs text-slate-600">Total Bayar</p>
                        <p class="font-code text-base font-bold text-slate-900">Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</p>
                    </div>
                    <a href="{{ route('orders.receipt', $order->id_pesanan) }}"
                       class="rounded-xl bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                        Buka E-Tiket
                    </a>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-600">
                Belum ada riwayat pesanan.
            </div>
        @endforelse
    </div>
</div>
@endsection
