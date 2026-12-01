<section class="mb-6" aria-label="Ringkasan laporan transaksi">
    <div class="grid md:grid-cols-3 gap-4 mb-4">
        <div class="panel">
            <p class="stat-label">Total transaksi</p><strong class="text-3xl">{{ $metrics['total'] }}</strong>
            <p class="text-xs text-slate-500">Sesuai filter dan hak akses</p>
        </div>
        <div class="panel">
            <p class="stat-label">Selesai</p><strong
                class="text-3xl text-emerald-700">{{ $metrics['completed'] }}</strong>
            <p class="text-sm">{{ $metrics['pending'] }} menunggu · {{ $metrics['cancelled'] }} dibatalkan</p>
        </div>
        <div class="panel">
            <p class="stat-label">Arsip dokumen</p><strong
                class="text-3xl">{{ $metrics['signed'] }}/{{ $metrics['completed'] }}</strong>
            <p class="text-sm">{{ $metrics['missing'] }} selesai belum diunggah</p>
        </div>
    </div>
    <div class="panel">
        <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
            <div>
                <h2 class="text-xl font-semibold">Tren transaksi selesai</h2>
                <p class="text-sm text-slate-500">12 bulan hingga bulan akhir filter (atau bulan ini), berdasarkan
                    tanggal kejadian, mengikuti filter.</p>
            </div>
            <a class="btn" href="{{ route('basts.report', ['type' => $type, ...$filters]) }}"><x-icon
                    name="download" />Ekspor laporan CSV</a>
        </div>
        <div class="space-y-2">
            @foreach ($metrics['months'] as $month)
                <div class="flex items-center gap-3 text-sm">
                    <span style="width:5rem;flex-shrink:0">{{ $month['label'] }}</span>
                    <meter class="w-full" min="0" max="{{ $metrics['peak'] }}" value="{{ $month['count'] }}"
                        aria-label="{{ $month['label'] }}: {{ $month['count'] }} transaksi selesai">{{ $month['count'] }}</meter>
                    <strong style="width:3rem;text-align:right">{{ $month['count'] }}</strong>
                </div>
            @endforeach
        </div>
    </div>
</section>
