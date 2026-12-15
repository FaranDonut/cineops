<div class="space-y-6">
    {{-- Milestone 1 --}}
    <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-white">Milestone 1: Fondasi Skema 7 Tabel ERD, FK, SP, Function &amp; Trigger</h3>
                <p class="text-xs text-slate-400">Audit live dari <code class="font-code text-slate-300">information_schema</code> database <code class="font-code text-[#E5A93C]">{{ $schemaAudit['database'] }}</code></p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-code">
                <span class="rounded-lg bg-[#1A2030] border border-[#2C3752] px-2.5 py-1 font-semibold text-white">{{ count($schemaAudit['tables']) }} Tabel/View</span>
                <span class="rounded-lg bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-1 font-semibold text-emerald-300">{{ count($schemaAudit['foreign_keys']) }} FK</span>
                <span class="rounded-lg bg-[#E5A93C]/15 border border-[#E5A93C]/30 px-2.5 py-1 font-semibold text-[#F0BC56]">{{ count($schemaAudit['routines']) }} SP/Function</span>
                <span class="rounded-lg bg-violet-500/15 border border-violet-500/30 px-2.5 py-1 font-semibold text-violet-300">{{ count($schemaAudit['triggers']) }} Trigger</span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Stored Procedures &amp; Functions</p>
                <div class="space-y-1.5 text-xs font-code">
                    @foreach($schemaAudit['routines'] as $r)
                        <div class="flex justify-between rounded-lg bg-[#151B2B] px-3 py-1.5">
                            <span class="text-slate-200">{{ $r->ROUTINE_NAME }}</span>
                            <span class="text-[#E5A93C] font-semibold">{{ $r->ROUTINE_TYPE }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Triggers (BEFORE &amp; AFTER)</p>
                <div class="space-y-1.5 text-xs font-code">
                    @foreach($schemaAudit['triggers'] as $t)
                        <div class="flex justify-between rounded-lg bg-[#151B2B] px-3 py-1.5">
                            <span class="text-slate-200">{{ $t->TRIGGER_NAME }}</span>
                            <span class="text-violet-300 font-semibold">{{ $t->ACTION_TIMING }} {{ $t->EVENT_MANIPULATION }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Milestone 2 --}}
    <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-4">
        <div>
            <h3 class="text-base font-bold text-white">Milestone 2: JOIN Multi-Tabel, CTE, Subquery &amp; Views</h3>
            <p class="text-xs text-slate-400">Live query dari CTE (<code class="font-code text-slate-300">WITH ... AS</code>), <code class="font-code text-slate-300">v_laporan_penjualan</code>, <code class="font-code text-slate-300">v_stok_kritis</code>, dan <code class="font-code text-slate-300">v_rekap_pesanan_bioskop</code></p>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">CTE: Top Film Terlaris</p>
                <div class="space-y-2 text-xs">
                    @foreach($analytics['top_film_cte'] as $f)
                        <div class="flex justify-between border-b border-[#1E263A] pb-1.5">
                            <span class="text-slate-200">#{{ $f->peringkat }} {{ $f->judul }}</span>
                            <span class="font-code font-bold text-[#E5A93C]">{{ $f->tiket_terjual }} tkt</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">CTE: Top Pelanggan</p>
                <div class="space-y-2 text-xs">
                    @foreach($analytics['top_pelanggan_cte'] as $p)
                        <div class="flex justify-between border-b border-[#1E263A] pb-1.5">
                            <span class="text-slate-200">#{{ $p->peringkat }} {{ $p->nama }}</span>
                            <span class="font-code font-bold text-emerald-400">Rp {{ number_format($p->total_belanja, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">View: Stok Kritis</p>
                <div class="space-y-2 text-xs">
                    @forelse($analytics['view_stok_kritis'] as $sk)
                        <div class="flex justify-between border-b border-[#1E263A] pb-1.5">
                            <span class="text-slate-200">{{ $sk->nama_item }}</span>
                            <span class="font-code font-bold text-red-400">{{ $sk->sisa_stok }} ({{ $sk->jenis }})</span>
                        </div>
                    @empty
                        <p class="text-slate-400">Semua stok aman.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Milestone 3: Benchmark Indexing --}}
    <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-white">Milestone 3: Pengujian Waktu Eksekusi Sebelum vs Sesudah Indexing</h3>
                <p class="text-xs text-slate-400">Komparasi <code class="font-code text-slate-300">IGNORE INDEX</code> vs <code class="font-code text-slate-300">FORCE INDEX</code> + rencana <code class="font-code text-slate-300">EXPLAIN</code> (10-500 iterasi)</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="number" id="bench-iterations" aria-label="Jumlah iterasi benchmark" value="150" min="10" max="500" class="cine-input font-code w-24 px-3 py-1.5 text-xs">
                <button type="button" id="btn-run-benchmark"
                        class="rounded-lg bg-[#E5A93C] px-4 py-2 text-xs font-bold text-[#0B0D14] hover:bg-[#F0BC56] cursor-pointer">
                    Jalankan Benchmark Indexing
                </button>
            </div>
        </div>
        <div id="benchmark-output" class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4 text-xs text-slate-300">
            Klik tombol di atas untuk menjalankan pengujian indexing live pada MySQL.
        </div>
    </div>

    {{-- Milestone 4 --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-4">
            <div>
                <h3 class="text-base font-bold text-white">Milestone 4: Simulasi Deadlock &amp; Event Scheduler</h3>
                <p class="text-xs text-slate-400">Uji lock conflict + consistent lock ordering, serta event <code class="font-code text-slate-300">evt_batalkan_pesanan_pending</code></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btn-run-deadlock" class="rounded-lg bg-[#E5A93C] px-3.5 py-2 text-xs font-bold text-[#0B0D14] hover:bg-[#F0BC56] cursor-pointer">
                    Simulasi Deadlock &amp; Penyelesaian
                </button>
                <button type="button" id="btn-run-event" class="rounded-lg border border-[#303C58] bg-[#1A2030] px-3.5 py-2 text-xs font-semibold text-white hover:border-[#E5A93C] cursor-pointer">
                    Jalankan Event Pembatalan Pending
                </button>
            </div>
            <div id="m4-output" class="rounded-xl border border-[#232C42] bg-[#0E121D] p-3.5 text-xs text-slate-300">
                Hasil eksekusi deadlock atau event scheduler akan tampil di sini.
            </div>
        </div>

        <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-3">
            <h3 class="text-base font-bold text-white">Milestone 4: Audit Hak Akses MySQL (2 Peran)</h3>
            <p class="text-xs text-slate-400">Live <code class="font-code text-slate-300">SHOW GRANTS</code> untuk <code class="font-code text-[#E5A93C]">kasir_bioskop</code> &amp; <code class="font-code text-emerald-300">pembeli_bioskop</code></p>
            @foreach($grantsAudit as $roleKey => $g)
                <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-3.5 text-xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-white">{{ $g['meta']['title'] }} (<code class="font-code text-slate-300">{{ $g['current_user'] }}</code>)</span>
                        <span class="rounded px-2 py-0.5 font-semibold {{ $g['connected'] ? 'bg-emerald-500/15 text-emerald-300' : 'bg-red-500/15 text-red-300' }}">
                            {{ $g['connected'] ? 'TERHUBUNG' : 'GAGAL' }}
                        </span>
                    </div>
                    <div class="font-code text-[11px] text-slate-400 space-y-0.5 max-h-24 overflow-y-auto">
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
        out.textContent = 'Menjalankan benchmark EXPLAIN & timing...';

        const res = await fetch('{{ route('admin.milestone.benchmark') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ iterations: Number(iterations) }),
        });
        const data = await res.json();
        let html = '<div class="grid grid-cols-1 gap-3 md:grid-cols-2">';
        Object.values(data.results || {}).forEach(r => {
            html += `<div class="rounded-xl border border-[#262F45] bg-[#151B2B] p-3.5">
                <p class="font-bold text-white">${r.label}</p>
                <p class="font-code mt-1.5 text-slate-300">Tanpa Index: <strong>${r.before_ms} ms</strong> (type: ${r.explain_before?.type || '-'})</p>
                <p class="font-code text-emerald-400">Dengan Index: <strong>${r.after_ms} ms</strong> (type: ${r.explain_after?.type || '-'}) · Speedup <strong>${r.speedup_x}x</strong></p>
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
        out.innerHTML = `<p class="font-bold text-emerald-400">Status: ${data.resolved ? 'RESOLVED' : 'ERROR'} (${data.duration_ms} ms)</p>
                         <p class="mt-1 text-slate-300">${data.detail}</p>`;
    });

    document.getElementById('btn-run-event')?.addEventListener('click', async () => {
        const out = document.getElementById('m4-output');
        out.textContent = 'Menjalankan event pembatalan pesanan Pending...';
        const res = await fetch('{{ route('admin.milestone.event') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        const data = await res.json();
        out.innerHTML = `<p class="font-bold text-[#E5A93C]">Event Berhasil (${data.duration_ms} ms)</p><p class="mt-1 text-slate-300">${data.message}</p>`;
    });
})();
</script>
@endpush
