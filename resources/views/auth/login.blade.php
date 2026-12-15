@extends('layouts.app')

@section('title', 'Masuk | CineOps POS SaaS Bioskop')

@section('content')
<div class="flex min-h-[82vh] items-center justify-center">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-blue-800 text-white">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2" y="6" width="20" height="12" rx="2"/>
                    <path d="M7 6v12M17 6v12M2 12h5M17 12h5"/>
                </svg>
            </div>
            <h1 class="font-code text-xl font-bold text-slate-900">CineOps POS Bioskop</h1>
            <p class="mt-1 text-sm text-slate-500">Masuk sebagai Kasir (Admin) atau Pembeli</p>
        </div>

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Kata Sandi</label>
                <input id="password" name="password" type="password" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-blue-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-900 transition cursor-pointer">
                Masuk ke Sistem
            </button>
        </form>

        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 space-y-1.5">
            <p class="font-semibold text-slate-800">Akun Demo Siap Pakai (password: <code class="font-code">password</code>)</p>
            <p><span class="font-semibold text-amber-800">Kasir (Admin):</span> <code class="font-code">kasir@cineops.id</code></p>
            <p><span class="font-semibold text-emerald-800">Pembeli:</span> <code class="font-code">pembeli@cineops.id</code></p>
        </div>

        <p class="mt-5 text-center text-sm text-slate-600">
            Belum punya akun pembeli?
            <a href="{{ route('register') }}" class="font-semibold text-blue-800 hover:underline">Daftar pembeli</a>
        </p>
        <p class="mt-2 text-center text-xs text-slate-500">
            Ingin membuka bioskop baru di CineOps SaaS?
            <a href="{{ route('register.tenant') }}" class="font-semibold text-amber-800 hover:underline">Daftarkan Tenant Baru</a>
        </p>
    </div>
</div>
@endsection
