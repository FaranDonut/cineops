<div class="space-y-6">
    {{-- Milestone 1: Analisis Fungsional/Nonfungsional & Fondasi Skema 3NF --}}
    <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-white">Milestone 1: Analisis Kebutuhan, ERD 3NF (&ge;5 Tabel), FK, SP, Function &amp; Trigger</h3>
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
            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4 text-xs space-y-1.5">
                <p class="font-bold uppercase tracking-wider text-[#E5A93C]">Kebutuhan Fungsional</p>
                <ul class="list-disc pl-4 space-y-1 text-slate-300">
                    <li>CRUD penuh data master (<code class="font-code">movie</code>, <code class="font-code">jadwal_tayang</code>, <code class="font-code">makanan_minuman</code>, <code class="font-code">pelanggan</code>).</li>
                    <li>Pemesanan tiket kursi interaktif + bundling F&amp;B atomik via Stored Procedure &amp; Trigger.</li>
                    <li>Laporan penjualan harian, okupansi studio, stok kritis, dan ekspor CSV.</li>
                    <li>RBAC 2 peran: Kasir (Admin) &amp; Pembeli (portal mandiri + e-tiket).</li>
                </ul>
            </div>
            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4 text-xs space-y-1.5">
                <p class="font-bold uppercase tracking-wider text-emerald-400">Kebutuhan Nonfungsional &amp; 3NF</p>
                <ul class="list-disc pl-4 space-y-1 text-slate-300">
                    <li>Integritas anti double-booking via <code class="font-code">UNIQUE(id_jadwal, kursi)</code> + <code class="font-code">lockForUpdate()</code> + TTL lock 5 menit.</li>
                    <li>Normalisasi 3NF pada 7 tabel inti ERD tanpa ketergantungan transitif.</li>
                    <li>Keamanan hak akses MySQL (<code class="font-code">GRANT</code>/<code class="font-code">REVOKE</code>), rate limiting, dan security headers.</li>
                    <li>Performa pencarian terindeks pada kolom judul, nama, dan tanggal pesanan.</li>
                </ul>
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

    {{-- Milestone 2: JOIN, CTE, Subquery & Views --}}
    <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-4">
        <div>
            <h3 class="text-base font-bold text-white">Milestone 2: JOIN Multi-Tabel, CTE, Subquery &amp; Views</h3>
            <p class="text-xs text-slate-400">Live query dari CTE (<code class="font-code text-slate-300">WITH ... AS</code>), Subquery (<code class="font-code text-slate-300">HAVING &gt;= AVG</code>), <code class="font-code text-slate-300">v_laporan_penjualan</code>, dan <code class="font-code text-slate-300">v_stok_kritis</code></p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">CTE: Top Film</p>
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
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">CTE: Top F&amp;B Terlaris</p>
                <div class="space-y-2 text-xs">
                    @foreach($analytics['top_makanan_cte'] as $m)
                        <div class="flex justify-between border-b border-[#1E263A] pb-1.5">
                            <span class="text-slate-200 truncate pr-2">#{{ $m->peringkat }} {{ $m->nama }}</span>
                            <span class="font-code font-bold text-emerald-400 shrink-0">{{ $m->porsi_terjual }}x</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Subquery: Belanja &ge; Rata-Rata</p>
                <div class="space-y-2 text-xs">
                    @forelse($analytics['pelanggan_di_atas_rata'] as $p)
                        <div class="flex justify-between border-b border-[#1E263A] pb-1.5">
                            <span class="text-slate-200">{{ $p->nama }}</span>
                            <span class="font-code font-bold text-emerald-400">Rp {{ number_format($p->total_belanja, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400">Belum ada data transaksi.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">View: Stok Kritis (<code class="font-code">v_stok_kritis</code>)</p>
                <div class="space-y-2 text-xs">
                    @forelse($analytics['view_stok_kritis'] as $sk)
                        <div class="flex items-center justify-between gap-2 border-b border-[#1E263A] pb-1.5">
                            <span class="text-slate-200 truncate">{{ $sk->nama_item }}</span>
                            <span class="font-code shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold {{ $sk->sisa_stok < 5 ? 'bg-red-500/20 text-red-300' : 'bg-[#E5A93C]/15 text-[#F0BC56]' }}">
                                {{ $sk->sisa_stok }} · {{ $sk->status_stok }}
                            </span>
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
                <p class="text-xs text-slate-400">Komparasi <code class="font-code text-slate-300">IGNORE INDEX</code> vs <code class="font-code text-slate-300">FORCE INDEX</code> + rencana <code class="font-code text-slate-300">EXPLAIN</code> pada 3.000 baris uji (auto-rollback, 10-200 iterasi)</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="number" id="bench-iterations" aria-label="Jumlah iterasi benchmark" value="60" min="10" max="200" class="cine-input font-code w-24 px-3 py-1.5 text-xs">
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

    {{-- Milestone 4: Deadlock, Event Scheduler (23:59 & Arsip > 30 Hari) & 2-Role GRANT/REVOKE --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-4">
            <div>
                <h3 class="text-base font-bold text-white">Milestone 4: Simulasi Deadlock &amp; Event Scheduler</h3>
                <p class="text-xs text-slate-400">Event aktif: <code class="font-code text-slate-300">evt_rekap_harian_2359</code> (23:59) &amp; <code class="font-code text-slate-300">evt_arsip_pesanan_lama</code> (&gt; 30 hari)</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btn-run-deadlock" class="rounded-lg bg-[#E5A93C] px-3.5 py-2 text-xs font-bold text-[#0B0D14] hover:bg-[#F0BC56] cursor-pointer">
                    Simulasi Deadlock &amp; Penyelesaian
                </button>
                <button type="button" onclick="runMilestoneEvent('rekap')" class="rounded-lg border border-[#303C58] bg-[#1A2030] px-3.5 py-2 text-xs font-semibold text-white hover:border-[#E5A93C] cursor-pointer">
                    Jalankan Rekap Harian (23:59)
                </button>
                <button type="button" onclick="runMilestoneEvent('arsip')" class="rounded-lg border border-[#303C58] bg-[#1A2030] px-3.5 py-2 text-xs font-semibold text-white hover:border-[#E5A93C] cursor-pointer">
                    Jalankan Arsip (&gt; 30 Hari)
                </button>
            </div>
            <div id="m4-output" class="rounded-xl border border-[#232C42] bg-[#0E121D] p-3.5 text-xs text-slate-300">
                Hasil eksekusi deadlock atau event scheduler akan tampil di sini.
            </div>
            <div class="rounded-xl border border-[#232C42] bg-[#0E121D] p-3.5 text-xs space-y-1.5">
                <p class="font-bold text-slate-300">Ringkasan Tabel Event: <code class="font-code text-[#E5A93C]">rekap_harian_bioskop</code> ({{ $rekapHarian->count() }} baris) · <code class="font-code text-emerald-300">arsip_pesanan</code> ({{ $arsipPesanan->count() }} baris)</p>
                @foreach($rekapHarian->take(3) as $rk)
                    <div class="flex justify-between font-code text-[11px] text-slate-400">
                        <span>{{ $rk->tanggal_rekap }} ({{ $rk->jumlah_pesanan }} order)</span>
                        <span class="text-[#E5A93C]">Rp {{ number_format($rk->total_pendapatan, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-[#262F45] bg-[#131722] p-5 space-y-3">
            <h3 class="text-base font-bold text-white">Milestone 4: Audit Hak Akses MySQL (GRANT &amp; REVOKE 2 Peran)</h3>
            <p class="text-xs text-slate-400">Live <code class="font-code text-slate-300">SHOW GRANTS</code> untuk <code class="font-code text-[#E5A93C]">kasir_bioskop</code> (Admin) &amp; <code class="font-code text-emerald-300">pembeli_bioskop</code> (REVOKE DELETE)</p>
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
        let html = `<p class="mb-3 text-slate-400">Dataset uji transaksional: <strong class="text-white">${Number(data.dataset_rows || 3000).toLocaleString('id-ID')} baris/tabel</strong> × <strong class="text-white">${data.iterations} iterasi</strong> (otomatis di-rollback setelah selesai)</p><div class="grid grid-cols-1 gap-3 md:grid-cols-2">`;
        Object.values(data.results || {}).forEach(r => {
            html += `<div class="rounded-xl border border-[#262F45] bg-[#151B2B] p-3.5">
                <p class="font-bold text-white">${r.label}</p>
                <p class="font-code mt-1.5 text-slate-300">Tanpa Index: <strong>${r.before_ms} ms</strong> (type: ${r.explain_before?.type || '-'}, rows: ${r.explain_before?.rows || '-'})</p>
                <p class="font-code text-emerald-400">Dengan Index: <strong>${r.after_ms} ms</strong> (type: ${r.explain_after?.type || '-'}, rows: ${r.explain_after?.rows || '-'}) · Speedup <strong class="text-[#E5A93C]">${r.speedup_x}x lebih cepat</strong></p>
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

    window.runMilestoneEvent = async function (action) {
        const out = document.getElementById('m4-output');
        out.textContent = 'Menjalankan event ' + action + '...';
        const res = await fetch('{{ route('admin.milestone.event') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ action }),
        });
        const data = await res.json();
        out.innerHTML = `<p class="font-bold text-[#E5A93C]">Event Berhasil (${data.duration_ms} ms)</p><p class="mt-1 text-slate-300">${data.message}</p>`;
    };
})();
</script>
@endpush
