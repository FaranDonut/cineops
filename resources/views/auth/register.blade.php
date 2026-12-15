@extends('layouts.app')

@section('title', 'Daftar Pembeli | CineOps POS Bioskop')

@section('content')
<div class="flex min-h-[82vh] items-center justify-center">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mb-6 text-center">
            <h1 class="font-code text-xl font-bold text-slate-900">Registrasi Pembeli</h1>
            <p class="mt-1 text-sm text-slate-500">Buat akun untuk memesan tiket &amp; F&amp;B secara mandiri</p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="tenant_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Bioskop / Tenant</label>
                <select id="tenant_id" name="tenant_id" required
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
                    @foreach($tenants as $tenant)
                        <option value="{{ $tenant->id }}">{{ $tenant->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">No. HP</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Kata Sandi</label>
                    <input id="password" name="password" type="password" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Ulangi Sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-700">
                </div>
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
