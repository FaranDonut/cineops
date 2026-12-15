<div class="space-y-6">
    {{-- Milestone 1: Fondasi Skema 3NF, FK, Routines, Triggers --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-code text-base font-bold text-slate-900">Milestone 1: Fondasi Skema 3NF, Relasi FK, SP, Function &amp; Trigger</h3>
                <p class="text-xs text-slate-500">Audit live dari <code class="font-code">information_schema</code> database <code class="font-code">{{ $schemaAudit['database'] }}</code></p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-code">
                <span class="rounded-lg bg-blue-50 px-2.5 py-1 font-semibold text-blue-800">{{ count($schemaAudit['tables']) }} Tabel/View</span>
                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-800">{{ count($schemaAudit['foreign_keys']) }} Foreign Key</span>
                <span class="rounded-lg bg-amber-50 px-2.5 py-1 font-semibold text-amber-800">{{ count($schemaAudit['routines']) }} SP/Function</span>
                <span class="rounded-lg bg-purple-50 px-2.5 py-1 font-semibold text-purple-800">{{ count($schemaAudit['triggers']) }} Trigger</span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-slate-200 p-3.5">
                <p class="text-xs font-bold uppercase text-slate-600 mb-2">Stored Procedures &amp; Functions</p>
                <div class="space-y-1 text-xs font-code">
                    @foreach($schemaAudit['routines'] as $r)
                        <div class="flex justify-between rounded bg-slate-50 px-2.5 py-1">
                            <span>{{ $r->ROUTINE_NAME }}</span>
                            <span class="text-blue-700 font-semibold">{{ $r->ROUTINE_TYPE }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 p-3.5">
                <p class="text-xs font-bold uppercase text-slate-600 mb-2">Triggers (BEFORE &amp; AFTER)</p>
                <div class="space-y-1 text-xs font-code">
                    @foreach($schemaAudit['triggers'] as $t)
                        <div class="flex justify-between rounded bg-slate-50 px-2.5 py-1">
                            <span>{{ $t->TRIGGER_NAME }}</span>
                            <span class="text-purple-700 font-semibold">{{ $t->ACTION_TIMING }} {{ $t->EVENT_MANIPULATION }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Milestone 2: Query Analitik JOIN, CTE, Subquery & View --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <div>
            <h3 class="font-code text-base font-bold text-slate-900">Milestone 2: JOIN Multi-Tabel, CTE, Subquery &amp; Views (Anti-Duplikasi)</h3>
            <p class="text-xs text-slate-500">Data analitik langsung dari CTE (<code class="font-code">WITH ... AS</code>), Subquery, <code class="font-code">v_laporan_penjualan</code>, <code class="font-code">v_stok_kritis</code>, dan <code class="font-code">v_rekap_pesanan_bioskop</code></p>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 p-3.5">
                <p class="text-xs font-bold uppercase text-slate-600 mb-2">CTE: Top Film Terlaris</p>
                <div class="space-y-1.5 text-xs">
                    @foreach($analytics['top_film_cte'] as $f)
                        <div class="flex justify-between border-b border-slate-100 pb-1">
                            <span>#{{ $f->peringkat }} {{ $f->judul }}</span>
                            <span class="font-code font-bold text-blue-800">{{ $f->tiket_terjual }} tkt</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 p-3.5">
                <p class="text-xs font-bold uppercase text-slate-600 mb-2">CTE: Top Pelanggan</p>
                <div class="space-y-1.5 text-xs">
                    @foreach($analytics['top_pelanggan_cte'] as $p)
                        <div class="flex justify-between border-b border-slate-100 pb-1">
                            <span>#{{ $p->peringkat }} {{ $p->nama }}</span>
                            <span class="font-code font-bold text-emerald-700">Rp {{ number_format($p->total_belanja, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 p-3.5">
                <p class="text-xs font-bold uppercase text-slate-600 mb-2">View: Stok Kritis (<code class="font-code">v_stok_kritis</code>)</p>
                <div class="space-y-1.5 text-xs">
                    @forelse($analytics['view_stok_kritis'] as $sk)
                        <div class="flex justify-between border-b border-slate-100 pb-1">
                            <span>{{ $sk->nama_item }}</span>
                            <span class="font-code font-bold text-red-600">{{ $sk->sisa_stok }} ({{ $sk->status_stok }})</span>
                        </div>
                    @empty
                        <p class="text-slate-400">Semua stok aman.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Milestone 3: Pengujian Indexing (EXPLAIN + Benchmark Sebelum vs Sesudah Index) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-code text-base font-bold text-slate-900">Milestone 3: Pengujian Waktu Eksekusi Query Sebelum vs Sesudah Indexing</h3>
                <p class="text-xs text-slate-500">Mengukur <code class="font-code">IGNORE INDEX</code> vs <code class="font-code">FORCE INDEX</code> + rencana eksekusi <code class="font-code">EXPLAIN</code> (aman &amp; terbatasi 10–500 iterasi)</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="number" id="bench-iterations" value="150" min="10" max="500" class="font-code w-24 rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <button type="button" id="btn-run-benchmark"
                        class="rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">
                    Jalankan Benchmark Indexing
                </button>
            </div>
        </div>
        <div id="benchmark-output" class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
            Klik tombol di atas untuk menjalankan pengujian indexing live pada MySQL.
        </div>
    </div>

    {{-- Milestone 4: Deadlock Demo, 2-Role GRANT/REVOKE, Event Scheduler --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-code text-base font-bold text-slate-900">Milestone 4: Simulasi Deadlock &amp; Event Scheduler</h3>
                    <p class="text-xs text-slate-500">Uji deadlock + lock ordering, serta eksekusi Rekap 23:59 &amp; Arsip &gt; 30 hari</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btn-run-deadlock" class="rounded-lg bg-amber-700 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-800 cursor-pointer">
                    Simulasi Deadlock &amp; Penyelesaian
                </button>
                <button type="button" onclick="runMilestoneEvent('rekap')" class="rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900 cursor-pointer">
                    Jalankan Rekap Harian (23:59)
                </button>
                <button type="button" onclick="runMilestoneEvent('arsip')" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Jalankan Arsip (&gt; 30 Hari)
                </button>
            </div>
            <div id="m4-output" class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-700">
                Hasil eksekusi deadlock atau event scheduler akan tampil di sini.
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
            <h3 class="font-code text-base font-bold text-slate-900">Milestone 4: Audit Hak Akses MySQL (2 Peran)</h3>
            <p class="text-xs text-slate-500">Disesuaikan tepat 2 peran: <code class="font-code">kasir_bioskop</code> (Admin) &amp; <code class="font-code">pembeli_bioskop</code></p>
            @foreach($grantsAudit as $roleKey => $g)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900">{{ $g['meta']['title'] }} (<code class="font-code">{{ $g['current_user'] }}</code>)</span>
                        <span class="rounded px-2 py-0.5 font-semibold {{ $g['connected'] ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                            {{ $g['connected'] ? 'TERHUBUNG' : 'GAGAL' }}
                        </span>
                    </div>
                    <div class="font-code text-[11px] text-slate-600 space-y-0.5 max-h-24 overflow-y-auto">
                        @foreach($g['grants'] as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    document.getElementById('btn-run-benchmark')?.addEventListener('click', async () => {
        const out = document.getElementById('benchmark-output');
        const iterations = document.getElementById('bench-iterations').value || 150;
        out.innerHTML = 'Menjalankan benchmark EXPLAIN & timing...';

        const res = await fetch('{{ route('admin.milestone.benchmark') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ iterations: Number(iterations) }),
        });
        const data = await res.json();
        let html = '<div class="grid grid-cols-1 gap-3 md:grid-cols-2">';
        Object.values(data.results || {}).forEach(r => {
            html += `<div class="rounded-lg border border-slate-200 bg-white p-3">
                <p class="font-bold text-slate-900">${r.label}</p>
                <p class="font-code mt-1 text-slate-600">Tanpa Index: <strong>${r.before_ms} ms</strong> (type: ${r.explain_before?.type || '-'})</p>
                <p class="font-code text-emerald-700">Dengan Index: <strong>${r.after_ms} ms</strong> (type: ${r.explain_after?.type || '-'}) · Speedup <strong>${r.speedup_x}x</strong></p>
            </div>`;
        });
        html += '</div>';
        out.innerHTML = html;
    });

    document.getElementById('btn-run-deadlock')?.addEventListener('click', async () => {
        const out = document.getElementById('m4-output');
        out.textContent = 'Menjalankan simulasi deadlock & consistent lock ordering...';
        const res = await fetch('{{ route('admin.milestone.deadlock') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        const data = await res.json();
        out.innerHTML = `<p class="font-bold text-emerald-800">Status: ${data.resolved ? 'RESOLVED' : 'ERROR'} (${data.duration_ms} ms)</p>
                         <p class="mt-1">${data.detail}</p>`;
    });

    window.runMilestoneEvent = async function (action) {
        const out = document.getElementById('m4-output');
        out.textContent = 'Menjalankan event ' + action + '...';
        const res = await fetch('{{ route('admin.milestone.event') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ action }),
        });
        const data = await res.json();
        out.innerHTML = `<p class="font-bold text-blue-800">Event Berhasil (${data.duration_ms} ms)</p><p class="mt-1">${data.message}</p>`;
    };
})();
</script>
@endpush
