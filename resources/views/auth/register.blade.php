@extends('layouts.app')

@section('title', 'Daftar Pembeli | CineOps POS Bioskop')

@section('content')
<div class="flex min-h-[82vh] items-center justify-center py-6">
    <div class="w-full max-w-md rounded-3xl border border-[#262F45] bg-[#131722] p-8 shadow-2xl">
        <div class="mb-6">
            <span class="font-code inline-block rounded bg-[#1C2336] px-2.5 py-1 text-[11px] font-semibold text-[#E5A93C] border border-[#2F3B57]">
                PORTAL PEMBELI
            </span>
            <h1 class="mt-3 text-2xl font-extrabold text-white">Registrasi Pembeli</h1>
            <p class="mt-1 text-sm text-slate-400">Pesan tiket &amp; pilih kursi auditorium langsung dari akun Anda.</p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="nama" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Nama Lengkap</label>
                <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required
                       class="cine-input mt-1.5 w-full px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="cine-input mt-1.5 w-full px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label for="no_hp" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">No. HP (untuk login)</label>
                <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp') }}" placeholder="0812xxxxxxxx" required
                       class="cine-input mt-1.5 w-full px-3.5 py-2.5 text-sm">
            </div>

            <button type="submit"
                    class="mt-2 w-full rounded-xl bg-[#E5A93C] px-4 py-3 text-sm font-extrabold text-[#0B0D14] hover:bg-[#F0BC56] transition cursor-pointer">
                Daftar &amp; Pilih Film
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            Sudah terdaftar?
            <a href="{{ route('login') }}" class="font-semibold text-[#E5A93C] hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
