@php
    $chartScale = max(4, (int) ceil($chartPeak / 4) * 4);
    $seriesCount = count($chartSeries);
    $step = 540 / max(1, count($chartRows));
    $barWidth = $seriesCount > 1 ? 13 : 20;
    $groupWidth = $seriesCount * $barWidth + ($seriesCount - 1) * 3;
@endphp
<div class="dark-legend">
    @foreach($chartSeries as $series)
        <span><i class="dark-dot {{ $series['color'] }}" aria-hidden="true"></i>{{ $series['label'] }}</span>
    @endforeach
</div>
<div class="dark-chart-scroll" tabindex="0" aria-label="Grafik bulanan, dapat digulir mendatar pada layar kecil">
    <svg class="dark-chart-svg" data-dashboard-chart role="img" aria-label="Grafik batang transaksi selesai 12 bulan" viewBox="0 0 600 180" xmlns="http://www.w3.org/2000/svg">
        @for($i = 0; $i <= 4; $i++)
            @php
                $y = 146 - $i * 31;
            @endphp
            <line class="gridline" x1="44" y1="{{ $y }}" x2="584" y2="{{ $y }}"/>
            <text x="36" y="{{ $y + 3 }}" text-anchor="end">{{ (int) ($chartScale * $i / 4) }}</text>
        @endfor
        @foreach($chartRows as $index => $month)
            @php
                $center = 44 + ($index + .5) * $step;
            @endphp
            @foreach($chartSeries as $j => $series)
                @php
                    $count = (int) ($month[$series['key']] ?? 0);
                    $height = 124 * $count / $chartScale;
                    $x = $center - $groupWidth / 2 + $j * ($barWidth + 3);
                @endphp
                <rect class="{{ $series['color'] === 'green' ? 'return-bar' : 'handover-bar' }}" x="{{ $x }}" y="{{ 146 - $height }}" width="{{ $barWidth }}" height="{{ $height }}" rx="2"><title>{{ $month['label'] }} · {{ $series['label'] }}: {{ $count }}</title></rect>
            @endforeach
            <text x="{{ $center }}" y="163" text-anchor="middle">{{ strlen($month['label']) === 7 && $month['label'][2] === '/' ? substr($month['label'], 0, 3) . substr($month['label'], -2) : $month['label'] }}</text>
        @endforeach
    </svg>
</div>
<table class="dark-visually-hidden" aria-label="Data grafik transaksi bulanan">
    <thead><tr><th>Bulan</th>@foreach($chartSeries as $series)<th>{{ $series['label'] }}</th>@endforeach</tr></thead>
    <tbody>@foreach($chartRows as $month)<tr><td>{{ $month['label'] }}</td>@foreach($chartSeries as $series)<td>{{ $month[$series['key']] ?? 0 }}</td>@endforeach</tr>@endforeach</tbody>
</table>
