@extends('layouts.app')

@section('title', 'Jadwal Film | CineOps Portal Pembeli')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-code text-xl font-bold text-slate-900">Sedang Tayang di {{ auth()->user()->tenant?->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">Pilih film &amp; jam tayang untuk memilih kursi secara interaktif</p>
        </div>
        <a href="{{ route('buyer.orders') }}"
           class="rounded-xl border border-blue-700 px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50 transition">
            Lihat Riwayat &amp; E-Tiket Saya
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        @forelse($movies as $movie)
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:shadow-md transition">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-md bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-800">{{ $movie->genre }}</span>
                        <span class="font-code rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700">{{ $movie->age_rating }} · {{ $movie->duration_minutes }} mnt</span>
                    </div>
                    <h2 class="mt-3 text-lg font-bold text-slate-900">{{ $movie->judul }}</h2>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 line-clamp-3">{{ $movie->synopsis }}</p>
                </div>

                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Jadwal Tersedia</p>
                    <div class="flex flex-wrap gap-2">
                        @forelse($movie->jadwalTayang as $st)
                            <a href="{{ route('buyer.showtime', $st->id_jadwal) }}"
                               class="rounded-lg border border-blue-200 bg-blue-50/60 px-3 py-1.5 text-xs font-semibold text-blue-900 hover:bg-blue-800 hover:text-white transition">
                                <span class="font-code">{{ $st->jam_tayang->format('H:i') }}</span>
                                <span class="text-[11px] opacity-80">· {{ $st->studio }} ({{ $st->stok_kursi }} kursi)</span>
                            </a>
                        @empty
                            <span class="text-xs text-slate-400">Belum ada jadwal tayang.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada film yang sedang tayang pada tenant ini.
            </div>
        @endforelse
    </div>
</div>
@endsection
