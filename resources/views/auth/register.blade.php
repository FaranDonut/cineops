@extends('layouts.app')

@section('title', 'Daftar Pembeli | CineOps POS Bioskop')

@section('content')
<div class="flex min-h-[82vh] items-center justify-center">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mb-6 text-center">
            <h1 class="font-code text-xl font-bold text-slate-900">Registrasi Pembeli</h1>
            <p class="mt-1 text-sm text-slate-600">Data tersimpan langsung pada tabel <code class="font-code text-blue-800">pelanggan</code></p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="nama" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Nama Lengkap</label>
                <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Email (Unik)</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
            </div>

            <div>
                <label for="no_hp" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">No. HP (dipakai sebagai sandi login)</label>
                <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp') }}" placeholder="0812xxxxxxxx" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-amber-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-800 transition cursor-pointer">
                Daftar &amp; Mulai Pesan
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-blue-800 hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
