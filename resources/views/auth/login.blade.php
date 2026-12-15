@extends('layouts.app')

@section('title', 'Masuk | CineOps POS Bioskop')

@section('content')
<div class="flex min-h-[84vh] items-center justify-center py-6">
    <div class="grid w-full max-w-4xl grid-cols-1 overflow-hidden rounded-3xl border border-[#262F45] bg-[#131722] shadow-2xl lg:grid-cols-12">
        {{-- Left Editorial Cinema Panel --}}
        <div class="relative flex flex-col justify-between bg-[#0E121D] p-8 lg:col-span-5 border-b lg:border-b-0 lg:border-r border-[#262F45]">
            <div>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E5A93C] text-[#0B0D14]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <rect x="2" y="5" width="20" height="14" rx="2.5"/>
                            <path d="M7 5v14M17 5v14M2 12h5M17 12h5"/>
                        </svg>
                    </div>
                    <span class="text-lg font-extrabold tracking-tight text-white">CineOps</span>
                </div>

                <h1 class="mt-8 text-2xl font-extrabold leading-snug text-white">
                    Loket Tiket &amp; F&amp;B dalam Satu Layar Operasional.
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-400">
                    Pemilihan kursi auditorium real-time, kunci kursi anti bentrok, sinkronisasi stok F&amp;B otomatis, dan e-tiket siap cetak.
                </p>
            </div>

            <div class="mt-8 space-y-3 border-t border-[#232C42] pt-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Isi Cepat Akun Demo</p>
                <div class="grid grid-cols-1 gap-2">
                    <button type="button" onclick="fillDemo('kasir@cineops.id', 'password')"
                            class="flex items-center justify-between rounded-xl border border-[#2C3752] bg-[#151B2B] px-3.5 py-2.5 text-left text-xs hover:border-[#E5A93C] transition cursor-pointer">
                        <div>
                            <p class="font-bold text-[#F0BC56]">Kasir (Admin)</p>
                            <p class="font-code text-slate-400">kasir@cineops.id</p>
                        </div>
                        <span class="rounded bg-[#E5A93C]/15 px-2 py-0.5 font-semibold text-[#E5A93C]">Isi</span>
                    </button>
                    <button type="button" onclick="fillDemo('budi@example.com', '081234567890')"
                            class="flex items-center justify-between rounded-xl border border-[#2C3752] bg-[#151B2B] px-3.5 py-2.5 text-left text-xs hover:border-emerald-400 transition cursor-pointer">
                        <div>
                            <p class="font-bold text-emerald-300">Pembeli (Budi Santoso)</p>
                            <p class="font-code text-slate-400">budi@example.com</p>
                        </div>
                        <span class="rounded bg-emerald-500/15 px-2 py-0.5 font-semibold text-emerald-300">Isi</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Right Login Form --}}
        <div class="flex flex-col justify-center p-8 sm:p-10 lg:col-span-7">
            <h2 class="text-xl font-bold text-white">Masuk ke CineOps POS</h2>
            <p class="mt-1 text-sm text-slate-400">Gunakan akun Kasir atau email &amp; No. HP Pembeli terdaftar.</p>

            <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           class="cine-input mt-1.5 w-full px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Kata Sandi / No. HP Pembeli</label>
                    <input id="password" name="password" type="password" required
                           class="cine-input mt-1.5 w-full px-3.5 py-2.5 text-sm">
                </div>

                <button type="submit"
                        class="mt-2 w-full rounded-xl bg-[#E5A93C] px-4 py-3 text-sm font-extrabold text-[#0B0D14] hover:bg-[#F0BC56] transition cursor-pointer">
                    Masuk ke Sistem
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-400">
                Belum terdaftar sebagai pembeli?
                <a href="{{ route('register') }}" class="font-semibold text-[#E5A93C] hover:underline">Daftar pembeli baru</a>
            </p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.fillDemo = function (email, pass) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
};
</script>
@endpush
