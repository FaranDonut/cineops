@extends('layouts.app')

@section('title', 'Dashboard Kasir (Admin) | CineOps POS')

@section('content')
<div class="space-y-6">
    {{-- Asymmetric Focal KPI Bar (R-14: 1 focal revenue hero + 3 compact operational metrics) --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="lg:col-span-5 rounded-2xl border border-[#E5A93C]/35 bg-gradient-to-br from-[#181D2E] to-[#111522] p-5 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#E5A93C]">Pendapatan Hari Ini (Lunas)</p>
                <p class="font-code mt-1.5 text-3xl font-extrabold tracking-tight text-white">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-400">Terhitung otomatis via <code class="font-code text-slate-300">fn_total_bayar()</code></p>
            </div>
            <div class="hidden sm:flex h-12 w-12 items-center justify-center rounded-xl bg-[#E5A93C]/15 text-[#E5A93C]" aria-hidden="true">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
            </div>
        </div>

        <div class="lg:col-span-7 grid grid-cols-3 divide-x divide-[#262F45] rounded-2xl border border-[#262F45] bg-[#131722]">
            <div class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pesanan Hari Ini</p>
                <p class="font-code mt-2 text-2xl font-bold text-white">{{ number_format($todayOrdersCount) }}</p>
                <p class="mt-1 text-xs text-slate-400">Tiket &amp; F&amp;B aktif</p>
            </div>
            <div class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jadwal Tayang</p>
                <p class="font-code mt-2 text-2xl font-bold text-emerald-400">{{ $showtimes->count() }}</p>
                <p class="mt-1 text-xs text-slate-400">Siap jual di loket</p>
            </div>
            <div class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Stok F&amp;B Kritis</p>
                <p class="font-code mt-2 text-2xl font-bold {{ $lowStockCount > 0 ? 'text-[#F0BC56]' : 'text-emerald-400' }}">{{ $lowStockCount }}</p>
                <p class="mt-1 text-xs text-slate-400">Item stok &le; 15</p>
            </div>
        </div>
    </div>

    {{-- In-Page 3-Context Switcher --}}
    <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-1.5">
        <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Konteks Dashboard Kasir">
            <button type="button" role="tab" aria-selected="{{ $activeContext === 'pos' ? 'true' : 'false' }}" aria-controls="context-pos" data-context-tab="pos"
                    class="context-tab flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition cursor-pointer {{ $activeContext === 'pos' ? 'bg-[#E5A93C] text-[#0B0D14]' : 'text-slate-300 hover:bg-[#1C2336] hover:text-white' }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <rect x="2" y="4" width="20" height="16" rx="2"/>
                    <path d="M7 15h0M2 9.5h20"/>
                </svg>
                1. Dashboard Pemesanan (Kasir)
            </button>

            <button type="button" role="tab" aria-selected="{{ $activeContext === 'crud' ? 'true' : 'false' }}" aria-controls="context-crud" data-context-tab="crud"
                    class="context-tab flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition cursor-pointer {{ $activeContext === 'crud' ? 'bg-[#E5A93C] text-[#0B0D14]' : 'text-slate-300 hover:bg-[#1C2336] hover:text-white' }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
                2. CRUD Manajerial
            </button>

            <button type="button" role="tab" aria-selected="{{ $activeContext === 'milestone' ? 'true' : 'false' }}" aria-controls="context-milestone" data-context-tab="milestone"
                    class="context-tab flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition cursor-pointer {{ $activeContext === 'milestone' ? 'bg-[#E5A93C] text-[#0B0D14]' : 'text-slate-300 hover:bg-[#1C2336] hover:text-white' }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M9 11l3 3L22 4"/>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
                3. Milestone 1–4 &amp; Pengujian (Indexing)
            </button>
        </div>
    </div>

    {{-- Context Panels --}}
    <section id="context-pos" role="tabpanel" class="context-panel {{ $activeContext === 'pos' ? '' : 'hidden' }}">
        @include('admin.partials.context-pos')
    </section>

    <section id="context-crud" role="tabpanel" class="context-panel {{ $activeContext === 'crud' ? '' : 'hidden' }}">
        @include('admin.partials.context-crud')
    </section>

    <section id="context-milestone" role="tabpanel" class="context-panel {{ $activeContext === 'milestone' ? '' : 'hidden' }}">
        @include('admin.partials.context-milestone')
    </section>
</div>
@endsection

@push('scripts')
<script>
window.switchDashboardContext = function (target) {
    document.querySelectorAll('.context-panel').forEach(el => {
        el.classList.toggle('hidden', el.id !== 'context-' + target);
    });
    document.querySelectorAll('.context-tab').forEach(btn => {
        const active = btn.dataset.contextTab === target;
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
        btn.classList.toggle('bg-[#E5A93C]', active);
        btn.classList.toggle('text-[#0B0D14]', active);
        btn.classList.toggle('text-slate-300', !active);
        btn.classList.toggle('hover:bg-[#1C2336]', !active);
        btn.classList.toggle('hover:text-white', !active);
    });
    const url = new URL(window.location.href);
    url.searchParams.set('context', target);
    window.history.replaceState({}, '', url.toString());
};

document.querySelectorAll('.context-tab').forEach(btn => {
    btn.addEventListener('click', () => window.switchDashboardContext(btn.dataset.contextTab));
});
</script>
@endpush
