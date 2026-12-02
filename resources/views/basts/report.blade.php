<section aria-label="Ringkasan laporan transaksi">
    <div class="dark-stats dark-report-stats">
        <div class="panel dark-stat">
            <div class="dark-stat-top"><span>Total transaksi</span><span class="dark-iconbox"><x-icon
                        name="file" /></span></div>
            <div class="dark-stat-value">{{ $metrics['total'] }}</div>
            <p class="dark-stat-note">Sesuai filter dan hak akses</p>
        </div>
        <div class="panel dark-stat">
            <div class="dark-stat-top"><span>Selesai</span><span class="dark-iconbox green"><x-icon
                        name="check" /></span></div>
            <div class="dark-stat-value">{{ $metrics['completed'] }}</div>
            <p class="dark-stat-note">Persetujuan lengkap</p>
        </div>
        <div class="panel dark-stat">
            <div class="dark-stat-top"><span>Menunggu</span><span class="dark-iconbox amber"><x-icon
                        name="history" /></span></div>
            <div class="dark-stat-value">{{ $metrics['pending'] }}</div>
            <p class="dark-stat-note">Dibatalkan: {{ $metrics['cancelled'] }}</p>
        </div>
        <div class="panel dark-stat">
            <div class="dark-stat-top"><span>Arsip dokumen</span><span class="dark-iconbox blue"><x-icon
                        name="file" /></span></div>
            <div class="dark-stat-value">{{ $metrics['signed'] }}/{{ $metrics['completed'] }}</div>
            <p class="dark-stat-note">{{ $metrics['missing'] }} selesai belum diunggah</p>
        </div>
    </div>
    <div class="dark-charts">
        <section class="panel" aria-labelledby="transaction-trend-heading">
            <div class="dark-chart-head">
                <div>
                    <h2 id="transaction-trend-heading">Tren transaksi selesai</h2>
                    <p>Tanggal kejadian · hingga bulan akhir filter · sesuai hak akses</p>
                </div><span class="dark-period">12 bulan</span>
            </div>
            @include('shared.transaction-chart', [
                'chartRows' => $metrics['months'],
                'chartPeak' => $metrics['peak'],
                'chartSeries' => [
                    [
                        'key' => 'count',
                        'label' => $type === 'return' ? 'Pengembalian' : 'Serah terima',
                        'color' => $type === 'return' ? 'green' : 'purple',
                    ],
                ],
            ])
        </section>
        <section class="panel" aria-labelledby="archive-completeness-heading">
            <div class="dark-chart-head">
                <div>
                    <h2 id="archive-completeness-heading">Kelengkapan arsip</h2>
                    <p>Dokumen transaksi selesai</p>
                </div>
            </div>
            <div class="dark-donut-layout">
                @include('shared.donut', [
                    'ringTotal' => $metrics['completed'],
                    'ringGreen' => $metrics['signed'],
                    'ringTitle' => 'Selesai',
                    'ringGreenLabel' => 'Arsip tersedia',
                ])
                <div class="dark-ring-legend">
                    <div class="dark-ring-row"><span><i class="dark-dot green" aria-hidden="true"></i>Arsip
                            tersedia</span><strong>{{ $metrics['signed'] }}</strong></div>
                    <div class="dark-ring-row"><span><i class="dark-dot purple" aria-hidden="true"></i>Belum
                            unggah</span><strong>{{ $metrics['missing'] }}</strong></div>
                    <div class="dark-ring-row">
                        <span>Kelengkapan</span><strong>{{ $metrics['completed'] ? number_format(($metrics['signed'] * 100) / $metrics['completed'], 1, ',', '.') . '%' : '—' }}</strong>
                    </div>
                </div>
            </div>
        </section>
    </div>
</section>
