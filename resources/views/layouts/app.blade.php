<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CineOps POS SaaS Bioskop')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@500;600;700&family=Fira+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @auth
    <header class="no-print sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-800 text-white shadow-sm">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="6" width="20" height="12" rx="2"/>
                        <path d="M7 6v12M17 6v12M2 12h5M17 12h5"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-code text-sm font-bold tracking-tight text-slate-900">CineOps POS</span>
                        <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-800 border border-blue-200">
                            {{ auth()->user()->tenant?->name ?? 'Bioskop SaaS' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">
                        {{ auth()->user()->isKasir() ? 'Workspace Kasir (Admin)' : 'Portal Pembeli Mandiri' }}
                    </p>
                </div>
            </div>

            <nav class="flex items-center gap-3">
                @if(auth()->user()->isPembeli())
                    <a href="{{ route('buyer.browse') }}"
                       class="rounded-lg px-3 py-1.5 text-sm font-medium {{ request()->routeIs('buyer.browse', 'buyer.showtime') ? 'bg-blue-50 text-blue-800' : 'text-slate-600 hover:bg-slate-100' }}">
                        Jadwal Film
                    </a>
                    <a href="{{ route('buyer.orders') }}"
                       class="rounded-lg px-3 py-1.5 text-sm font-medium {{ request()->routeIs('buyer.orders') ? 'bg-blue-50 text-blue-800' : 'text-slate-600 hover:bg-slate-100' }}">
                        Pesanan &amp; E-Tiket
                    </a>
                @else
                    <a href="{{ route('admin.reports.export') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        Ekspor CSV
                    </a>
                @endif

                <div class="hidden sm:flex items-center gap-2 border-l border-slate-200 pl-3">
                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ auth()->user()->isKasir() ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900' }}">
                        {{ auth()->user()->isKasir() ? 'KASIR / ADMIN' : 'PEMBELI' }}
                    </span>
                    <span class="text-sm font-medium text-slate-700">{{ auth()->user()->name }}</span>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-red-50 hover:text-red-700 hover:border-red-200 transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </nav>
        </div>
    </header>
    @endauth

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
        @if(session('success'))
            <div class="no-print mb-4 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('warning'))
            <div class="no-print mb-4 flex items-center justify-between rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="no-print mb-4 flex items-center justify-between rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="no-print mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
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
