@extends('layouts.app')

@section('title', 'Daftarkan Tenant Bioskop Baru | CineOps SaaS')

@section('content')
<div class="flex min-h-[84vh] items-center justify-center py-6">
    <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mb-6 text-center">
            <span class="inline-block rounded-md bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 border border-blue-200">SaaS Onboarding</span>
            <h1 class="font-code mt-2 text-xl font-bold text-slate-900">Daftarkan Bioskop Baru</h1>
            <p class="mt-1 text-sm text-slate-500">Buat workspace tenant terisolasi lengkap dengan cabang pertama, tier kursi, dan Studio 1 siap pakai.</p>
        </div>

        <form method="POST" action="{{ route('register.tenant.submit') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="tenant_name" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Brand / Tenant</label>
                    <input id="tenant_name" name="tenant_name" type="text" value="{{ old('tenant_name') }}" placeholder="Contoh: Prima Cinema" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-700">
                </div>
                <div>
                    <label for="cinema_name" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Cabang Pertama</label>
                    <input id="cinema_name" name="cinema_name" type="text" value="{{ old('cinema_name') }}" placeholder="Contoh: Prima Mall Senayan" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-700">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="city" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Kota</label>
                    <input id="city" name="city" type="text" value="{{ old('city') }}" placeholder="Jakarta" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-700">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">No. HP Kasir Utama</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-700">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Kasir (Admin)</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-700">
                </div>
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Email Login Kasir</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-700">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Kata Sandi</label>
                    <input id="password" name="password" type="password" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-700">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Konfirmasi Sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-700">
                </div>
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-blue-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-900 transition cursor-pointer">
                Buat Workspace Tenant Bioskop
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-blue-800 hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
