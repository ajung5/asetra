<p class="text-slate-400 mb-3" aria-live="polite">Ringkasan mengikuti filter inventaris · {{ number_format($total + $inactiveTotal, 0, ',', '.') }} aset cocok. Pilih Semua lifecycle untuk melihat aset aktif dan nonaktif sekaligus.</p>
@php
    $formattedActiveValue = number_format($value, 0, ',', '.');
    $assetStats = [
        ['label' => 'Aset aktif', 'description' => 'Inventaris operasional', 'value' => number_format($total, 0, ',', '.'), 'icon' => 'box', 'color' => '', 'kind' => 'active'],
        ['label' => 'Nilai perolehan aktif', 'description' => 'Nilai aset operasional', 'value' => $formattedActiveValue, 'icon' => 'building', 'color' => 'blue', 'kind' => 'money'],
        ['label' => 'Aset tersedia', 'description' => 'Belum ada pengguna aktif', 'value' => number_format($dashboard['available'], 0, ',', '.'), 'icon' => 'check', 'color' => 'green', 'kind' => 'available'],
        ['label' => 'Aset nonaktif', 'description' => 'Di luar inventaris aktif', 'value' => number_format($inactiveTotal, 0, ',', '.'), 'icon' => 'history', 'color' => 'amber', 'kind' => 'inactive'],
    ];
@endphp
<div class="dark-stats asset-dashboard-stats">
    @foreach ($assetStats as $stat)
        <div class="panel dark-stat asset-kpi asset-kpi-{{ $stat['kind'] }}">
            <div class="asset-kpi-main">
                <div class="asset-kpi-label">
                    <span class="asset-kpi-title">{{ $stat['label'] }}</span>
                    <span class="asset-kpi-description">{{ $stat['description'] }}</span>
                </div>
                <div class="asset-kpi-value" @if($stat['kind'] === 'money') title="Rp. {{ $formattedActiveValue }}" @endif>
                    @if ($stat['kind'] === 'money')
                        <span class="asset-stat-currency">Rp.</span>
                        <span class="asset-stat-amount" data-kpi-fit style="--fit-chars: {{ strlen($stat['value']) }}"><span data-kpi-fit-text>{{ $stat['value'] }}</span></span>
                    @else
                        <span class="asset-kpi-count" data-kpi-fit style="--fit-chars: {{ strlen($stat['value']) }}"><span data-kpi-fit-text>{{ $stat['value'] }}</span></span>
                    @endif
                </div>
                <span class="dark-iconbox {{ $stat['color'] }}" aria-hidden="true"><x-icon :name="$stat['icon']" /></span>
            </div>
            <p class="dark-stat-note asset-kpi-footer">
                <span class="asset-kpi-dot" aria-hidden="true"></span>
                <span>
                    @switch($stat['kind'])
                        @case('active')
                            <strong>{{ $dashboard['used'] }} digunakan</strong> · {{ $dashboard['available'] }} tersedia
                            @break
                        @case('money')
                            {{ number_format($total, 0, ',', '.') }} aset aktif
                            @break
                        @case('available')
                            Siap digunakan
                            @break
                        @default
                            Arsip dan proses BMD
                    @endswitch
                </span>
            </p>
        </div>
    @endforeach
</div>
<script src="{{ asset('js/asset-kpi-fit.js') }}?v={{ config('asetra.version') }}-kpi3" defer></script>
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
