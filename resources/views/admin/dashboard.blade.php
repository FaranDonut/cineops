@extends('layouts.app')

@section('title', 'Dashboard Kasir (Admin) | 3 Konteks Terpadu')

@section('content')
<div class="space-y-6">
    {{-- KPI Header --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pendapatan Hari Ini</p>
            <p class="font-code mt-1 text-2xl font-bold text-slate-900">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Transaksi status Lunas</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pesanan Hari Ini</p>
            <p class="font-code mt-1 text-2xl font-bold text-blue-800">{{ number_format($todayOrdersCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Tiket &amp; F&amp;B aktif</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jadwal Tayang Aktif</p>
            <p class="font-code mt-1 text-2xl font-bold text-slate-900">{{ $showtimes->count() }}</p>
            <p class="mt-1 text-xs text-slate-500">Siap jual di loket POS</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Stok F&amp;B Kritis</p>
            <p class="font-code mt-1 text-2xl font-bold {{ $lowStockCount > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ $lowStockCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Item di bawah batas minimum</p>
        </div>
    </div>

    {{-- In-Page 3-Context Switcher (Tanpa Pindah Halaman) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-2 shadow-xs">
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Konteks Dashboard Kasir">
            <button type="button" role="tab" aria-selected="{{ $activeContext === 'pos' ? 'true' : 'false' }}" aria-controls="context-pos" data-context-tab="pos"
                    class="context-tab flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition cursor-pointer {{ $activeContext === 'pos' ? 'bg-blue-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2" y="4" width="20" height="16" rx="2"/>
                    <path d="M7 15h0M2 9.5h20"/>
                </svg>
                1. Dashboard Pemesanan (Kasir)
                <span class="rounded-md px-1.5 py-0.5 text-[10px] {{ $activeContext === 'pos' ? 'bg-blue-700 text-blue-100' : 'bg-slate-200 text-slate-700' }}">Default</span>
            </button>

            <button type="button" role="tab" aria-selected="{{ $activeContext === 'crud' ? 'true' : 'false' }}" aria-controls="context-crud" data-context-tab="crud"
                    class="context-tab flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition cursor-pointer {{ $activeContext === 'crud' ? 'bg-blue-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
                2. CRUD Manajerial
            </button>

            <button type="button" role="tab" aria-selected="{{ $activeContext === 'milestone' ? 'true' : 'false' }}" aria-controls="context-milestone" data-context-tab="milestone"
                    class="context-tab flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition cursor-pointer {{ $activeContext === 'milestone' ? 'bg-blue-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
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
        btn.classList.toggle('bg-blue-800', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('shadow-xs', active);
        btn.classList.toggle('text-slate-600', !active);
        btn.classList.toggle('hover:bg-slate-100', !active);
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
