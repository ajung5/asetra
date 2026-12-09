<p class="text-slate-400 mb-3" aria-live="polite">Ringkasan mengikuti filter inventaris · {{ number_format($assets->total(), 0, ',', '.') }} aset cocok. Pilih Semua lifecycle untuk melihat aset aktif dan nonaktif sekaligus.</p>
<div class="dark-stats asset-dashboard-stats">
    <div class="panel dark-stat">
        <div class="dark-stat-top"><span>Aset aktif</span><span class="dark-iconbox"><x-icon name="box" /></span></div>
        <div class="dark-stat-value">{{ number_format($total, 0, ',', '.') }}</div>
        <p class="dark-stat-note"><strong>{{ $dashboard['used'] }} digunakan</strong> · {{ $dashboard['available'] }} tersedia</p>
    </div>
    <div class="panel dark-stat">
        <div class="dark-stat-top"><span>Nilai perolehan aktif</span><span class="dark-iconbox blue"><x-icon name="building" /></span></div>
        @php($formattedActiveValue = number_format($value, 0, ',', '.'))
        <div class="dark-stat-value money asset-stat-money" title="Rp. {{ $formattedActiveValue }}">
            <span class="asset-stat-currency">Rp.</span>
            <span class="asset-stat-amount" style="--amount-length: {{ strlen($formattedActiveValue) }}">{{ $formattedActiveValue }}</span>
        </div>
        <p class="dark-stat-note">Nilai inventaris operasional</p>
    </div>
    <div class="panel dark-stat">
        <div class="dark-stat-top"><span>Aset tersedia</span><span class="dark-iconbox green"><x-icon name="check" /></span></div>
        <div class="dark-stat-value">{{ $dashboard['available'] }}</div>
        <p class="dark-stat-note">Belum ada pengguna aktif</p>
    </div>
    <div class="panel dark-stat">
        <div class="dark-stat-top"><span>Aset nonaktif</span><span class="dark-iconbox amber"><x-icon name="history" /></span></div>
        <div class="dark-stat-value">{{ $inactiveTotal }}</div>
        <p class="dark-stat-note">Arsip dan proses BMD</p>
    </div>
</div>
<div class="dark-charts">
    <section class="panel" aria-labelledby="inventory-trend-heading">
        <div class="dark-chart-head"><div><h2 id="inventory-trend-heading">Aktivitas transaksi</h2><p>Transaksi selesai dari aset sesuai filter dan hak akses · tanggal kejadian</p></div><span class="dark-period">12 bulan</span></div>
        @include('shared.transaction-chart', ['chartRows'=>$dashboard['months'], 'chartPeak'=>$dashboard['peak'], 'chartSeries'=>[['key'=>'handover','label'=>'Serah terima','color'=>'purple'],['key'=>'return','label'=>'Pengembalian','color'=>'green']]])
    </section>
    <section class="panel" aria-labelledby="inventory-composition-heading">
        <div class="dark-chart-head"><div><h2 id="inventory-composition-heading">Komposisi aset aktif</h2><p>Distribusi status inventaris</p></div></div>
        <div class="dark-donut-layout">
            @include('shared.donut', ['ringTotal'=>$total, 'ringGreen'=>$dashboard['used'], 'ringTitle'=>'Aset aktif', 'ringGreenLabel'=>'Digunakan'])
            <div class="dark-ring-legend">
                <div class="dark-ring-row"><span><i class="dark-dot green" aria-hidden="true"></i>Digunakan</span><strong>{{ $dashboard['used'] }}</strong></div>
                <div class="dark-ring-row"><span><i class="dark-dot purple" aria-hidden="true"></i>Tersedia</span><strong>{{ $dashboard['available'] }}</strong></div>
                <div class="dark-ring-row"><span>Aset nonaktif</span><strong>{{ $inactiveTotal }}</strong></div>
            </div>
        </div>
    </section>
</div>
