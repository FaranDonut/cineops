<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CineOps POS Bioskop')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0B0D14] text-slate-100 antialiased selection:bg-[#E5A93C] selection:text-[#0B0D14]">
    @if(\App\Support\PosSession::check())
    <header class="no-print sticky top-0 z-30 border-b border-[#262F45] bg-[#0E111B]/95 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6">
            <div class="flex items-center gap-3.5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E5A93C] text-[#0B0D14] font-extrabold shadow-sm" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect x="2" y="5" width="20" height="14" rx="2.5"/>
                        <path d="M7 5v14M17 5v14M2 12h5M17 12h5"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-extrabold tracking-tight text-white">CineOps</span>
                        <span class="font-code rounded bg-[#1C2336] px-2 py-0.5 text-[11px] font-semibold text-[#E5A93C] border border-[#2F3B57]">
                            BOX OFFICE POS
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">
                        {{ \App\Support\PosSession::isKasir() ? 'Workspace Kasir & Administrasi' : 'Portal Pemesanan Tiket Mandiri' }}
                    </p>
                </div>
            </div>

            <nav aria-label="Navigasi utama" class="flex items-center gap-2.5 sm:gap-3">
                @if(\App\Support\PosSession::isPembeli())
                    <a href="{{ route('buyer.browse') }}"
                       class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ request()->routeIs('buyer.browse', 'buyer.showtime') ? 'bg-[#E5A93C] text-[#0B0D14]' : 'text-slate-300 hover:bg-[#1A2030] hover:text-white' }}">
                        Jadwal Film
                    </a>
                    <a href="{{ route('buyer.orders') }}"
                       class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ request()->routeIs('buyer.orders') ? 'bg-[#E5A93C] text-[#0B0D14]' : 'text-slate-300 hover:bg-[#1A2030] hover:text-white' }}">
                        E-Tiket Saya
                    </a>
                @else
                    <a href="{{ route('admin.reports.export') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-[#2D3852] bg-[#131722] px-3 py-1.5 text-xs font-semibold text-slate-200 hover:border-[#E5A93C] hover:text-[#E5A93C] transition">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        Ekspor CSV
                    </a>
                @endif

                <div class="hidden sm:flex items-center gap-2.5 border-l border-[#262F45] pl-3.5">
                    <span class="rounded-md px-2 py-0.5 text-[11px] font-bold tracking-wide {{ \App\Support\PosSession::isKasir() ? 'bg-[#E5A93C]/15 text-[#F0BC56] border border-[#E5A93C]/30' : 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' }}">
                        {{ \App\Support\PosSession::isKasir() ? 'KASIR' : 'PEMBELI' }}
                    </span>
                    <span class="text-sm font-semibold text-slate-200">{{ \App\Support\PosSession::name() }}</span>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-[#2D3852] bg-[#131722] px-3 py-1.5 text-xs font-semibold text-slate-300 hover:border-red-500/60 hover:bg-red-500/10 hover:text-red-300 transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </nav>
        </div>
    </header>
    @endif

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
        @if(session('success'))
            <div role="status" class="no-print mb-5 rounded-xl border border-emerald-500/35 bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div role="status" class="no-print mb-5 rounded-xl border border-[#E5A93C]/40 bg-[#E5A93C]/10 px-4 py-3 text-sm font-medium text-[#F5CB74]">
                {{ session('warning') }}
            </div>
        @endif

        @if(session('error'))
            <div role="alert" class="no-print mb-5 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm font-medium text-red-200">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="no-print mb-5 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
