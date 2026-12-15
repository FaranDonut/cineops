@extends('layouts.app')

@section('title', 'Jadwal Film | CineOps Portal Pembeli')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-[#262F45] bg-gradient-to-r from-[#171C2D] to-[#111522] p-6 sm:p-7 flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="font-code inline-block rounded bg-[#E5A93C]/15 px-2.5 py-0.5 text-[11px] font-bold text-[#F0BC56] border border-[#E5A93C]/30">NOW SHOWING</span>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-white">Pilih Film &amp; Jadwal Tayang</h1>
            <p class="mt-1 text-sm text-slate-400">Klik jam tayang untuk memilih kursi auditorium secara real-time</p>
        </div>
        <a href="{{ route('buyer.orders') }}"
           class="rounded-xl border border-[#E5A93C]/50 bg-[#151A29] px-4 py-2.5 text-sm font-bold text-[#F0BC56] hover:bg-[#E5A93C] hover:text-[#0B0D14] transition">
            Lihat E-Tiket Saya
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        @forelse($movies as $movie)
            <div class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-[#262F45] bg-[#131722] hover:border-[#E5A93C]/60 transition">
                {{-- Editorial Poster Header --}}
                <div class="relative bg-gradient-to-br from-[#1C2338] to-[#0E121D] p-5 border-b border-[#232C42]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-md bg-[#E5A93C]/15 px-2.5 py-0.5 text-[11px] font-bold text-[#F0BC56] border border-[#E5A93C]/30">{{ $movie->genre }}</span>
                        <span class="font-code text-xs text-slate-400">#{{ $movie->id_movie }}</span>
                    </div>
                    <h2 class="mt-4 text-xl font-extrabold text-white group-hover:text-[#F0BC56] transition">{{ $movie->judul }}</h2>
                </div>

                <div class="p-5">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Jadwal Tersedia</p>
                    <div class="flex flex-wrap gap-2">
                        @forelse($movie->jadwalTayang as $st)
                            <a href="{{ route('buyer.showtime', $st->id_jadwal) }}"
                               class="rounded-xl border border-[#2C3752] bg-[#192033] px-3.5 py-2 text-xs font-semibold text-slate-200 hover:border-[#E5A93C] hover:bg-[#E5A93C] hover:text-[#0B0D14] transition">
                                <span class="font-code font-bold">{{ $st->jam_tayang->format('d/m H:i') }}</span>
                                <span class="ml-1 opacity-85">· {{ $st->studio }} ({{ $st->stok_kursi }})</span>
                            </a>
                        @empty
                            <span class="text-xs text-slate-400">Belum ada jadwal tayang.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-[#262F45] bg-[#131722] p-10 text-center text-sm text-slate-400">
                Belum ada film yang sedang tayang.
            </div>
        @endforelse
    </div>
</div>
@endsection
