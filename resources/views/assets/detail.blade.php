@unless(request()->boolean('modal') && request()->boolean('fragment'))
    <link rel="stylesheet" href="{{ asset('css/asset-inventory.css') }}?v={{ config('asetra.version') }}">
@endunless
@php
    $canManage = auth()->user()->admin() || auth()->user()->hasFunctionInOpd('manager', (int) $asset->opd_id);
    $currentHolderOpdId = $asset->holderOpdId();
@endphp
<div class="asset-detail-head">
    <div class="asset-detail-identity">
        <p class="asset-detail-inventory-id">{{ $asset->inventory_id }}</p>
        <div class="asset-detail-title-row">
            <h1 class="asset-name"><x-asset-icon :asset="$asset" /><span class="asset-title-text">{{ $asset->name }}</span></h1>
            <div class="asset-detail-status" role="group" aria-label="Status aset">@include('assets.status')</div>
        </div>
    </div>
    <div class="asset-detail-actions">
        @unless(request()->boolean('modal'))
            <a class="btn" href="{{ route('assets.index') }}" data-back-to-inventory><x-icon name="arrow-left" />Kembali</a>
        @endunless
        @if($canManage && $asset->isOperational())<a class="btn" target="_top" href="{{ route('assets.edit', $asset) }}"><x-icon name="edit" />Edit</a>@endif
        @if(App\Services\AssetLifecycle::canRead(auth()->user(), $asset))
            <a class="btn" target="_top" href="{{ route('assets.lifecycle', $asset) }}">Manajemen lifecycle</a>
        @endif
        @if(App\Services\Access::canPrepareBast(auth()->user(), $asset) && $asset->isOperational())
            <a class="btn primary" target="_top" href="{{ route('basts.create', $asset) }}"><x-icon name="file" />{{ $asset->holder_id ? 'Buat pengembalian' : 'Buat BAST' }}</a>
        @endif
    </div>
</div>
<section class="panel mb-6 asset-current-holder" aria-labelledby="asset-current-holder-title">
    <h2 id="asset-current-holder-title" class="text-xl font-semibold mb-4">Pengguna aset saat ini</h2>
    <dl class="asset-current-holder-grid">
        <div>
            <dt>Nama pengguna</dt>
            <dd>{{ $asset->holder_id ? ($asset->holder?->name ?? 'Pengguna tidak ditemukan') : 'Belum ada pengguna aktif.' }}</dd>
        </div>
        @if($asset->holder_id)
            <div>
                <dt>NIP</dt>
                <dd>{{ $asset->holder?->nip ?: '—' }}</dd>
            </div>
            <div>
                <dt>Jabatan</dt>
                <dd>{{ $asset->holder?->positionForOpd((int) $currentHolderOpdId) ?: '—' }}</dd>
            </div>
            <div>
                <dt>Unit Kerja pengguna aktif</dt>
                <dd>{{ App\Models\Opd::find($currentHolderOpdId)?->name ?? '—' }}</dd>
            </div>
        @endif
        <div>
            <dt>Unit Kerja pemilik</dt>
            <dd>{{ $asset->opd->name }}</dd>
        </div>
    </dl>
</section>
<div class="grid lg:grid-cols-[1fr_240px] gap-6">
    <section class="panel grid md:grid-cols-3 gap-6">
        @foreach(config('asset_fields') as $f => $label)
            <div><p class="text-xs text-slate-400 uppercase mb-1">{{ $label }}</p><div class="break-words">
                @if($f === 'opd_id'){{ $asset->opd->name }}
                @elseif($f === 'holder_id'){{ $asset->holder?->name ?? 'Belum ditetapkan' }}
                @elseif($f === 'acquired_at'){{ $asset->acquired_at->format('d-m-Y') }}
                @elseif($f === 'price')Rp {{ number_format($asset->price, 0, ',', '.') }}
                @elseif($f === 'archived'){{ $asset->archived ? 'Ya' : 'Tidak' }}
                @else{{ $asset->$f ?? '—' }}@endif
            </div></div>
        @endforeach
    </section>
    <div class="panel">
        @if(App\Services\AssetTracking::baseUrl() !== null)
            <img alt="QR pelacakan aset" src="data:image/svg+xml;base64,{{ base64_encode(App\Services\Qr::svg(App\Services\AssetTracking::url($asset->uuid))) }}">
            <p class="text-xs text-slate-400 mt-3">{{ 'Pemindaian QR membuka verifikasi publik tanpa login. Detail internal tetap dilindungi.' }}</p>
        @else
            <p class="text-sm text-slate-500">{{ 'QR belum tersedia. Administrator harus mengatur ASETRA_TRACKING_URL ke alamat HTTPS permanen sebelum mencetak.' }}</p>
        @endif
        <form method="post" action="{{ route('assets.labels') }}" target="_blank" class="mt-4">@csrf<input type="hidden" name="ids[]" value="{{ $asset->id }}"><label class="text-sm">Format stiker<select name="format" aria-label="Format stiker">
                <option value="official">Kartu inventaris · 7 × 4 cm</option>
                <option value="compact">QR ringkas · 2,5 × 2,5 cm</option>
            </select></label><button class="btn w-full mt-3"><x-icon name="qr" />{{ 'Cetak stiker' }}</button></form>
    </div>
</div>
<link rel="stylesheet" href="{{ asset('css/asset-photos.css') }}?v={{ config('asetra.version') }}">
@include('assets.photos')
@if ($assetMap = App\Services\AssetCoordinates::maps($asset))
    <section class="panel mt-6" aria-labelledby="asset-map-title">
        <h2 id="asset-map-title" class="font-semibold text-xl">Lokasi Unit Kerja saat ini</h2>
        <p class="text-sm text-slate-500 mt-2">{{ $assetMap['unit'] }}</p>
        <a class="btn mt-3" href="{{ $assetMap['url'] }}" target="_blank" rel="noopener noreferrer"
            aria-label="Buka peta lokasi aset di Google Maps">Buka peta lokasi aset</a>
    </section>
@endif
<section class="panel asset-history-panel" aria-labelledby="asset-history-title">
    <h2 id="asset-history-title" class="text-xl font-semibold mb-3">Riwayat pengguna aset</h2>
    <p class="text-sm text-slate-500 mb-4">Riwayat serah terima dan pengembalian yang telah selesai. Identitas mengikuti snapshot BAST, bukan profil saat ini.</p>
    <div class="asset-history-container">
        <table class="asset-usage-history" role="table" aria-labelledby="asset-history-title">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader" class="history-date">Tanggal BAST</th>
                    <th scope="col" role="columnheader" class="history-transaction">Transaksi</th>
                    <th scope="col" role="columnheader" class="history-user">Pengguna</th>
                    <th scope="col" role="columnheader" class="history-opd">Unit Kerja pengguna</th>
                    <th scope="col" role="columnheader" class="history-number">Nomor BAST</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @forelse($usageHistory as $record)
                    <tr role="row">
                        <td role="cell" class="history-date" data-label="Tanggal BAST"><time datetime="{{ $record->occurred_at->format('Y-m-d') }}">{{ $record->occurred_at->format('d-m-Y') }}</time></td>
                        <td role="cell" class="history-transaction" data-label="Transaksi"><span class="history-event {{ $record->type === 'return' ? 'history-return' : 'history-handover' }}">{{ $record->type === 'return' ? 'Pengembalian' : 'Serah terima' }}</span></td>
                        <td role="cell" class="history-user" data-label="Pengguna"><div><strong>{{ $record->snapshot['user']['name'] ?? '—' }}</strong><div class="history-position">{{ $record->snapshot['user']['position'] ?? '—' }}</div></div></td>
                        <td role="cell" class="history-opd" data-label="Unit Kerja pengguna">{{ $record->snapshot['holder_opd']['name'] ?? $record->snapshot['opd']['name'] ?? '—' }}</td>
                        <td role="cell" class="history-number" data-label="Nomor BAST">@if(App\Services\Access::canViewBast(auth()->user(), $record))<a class="text-emerald-700 underline" target="_top" href="{{ route('basts.show', $record) }}">{{ $record->number }}</a>@else{{ $record->number }}@endif</td>
                    </tr>
                @empty
                    <tr role="row" class="history-empty"><td role="cell" colspan="5">Belum ada riwayat pengguna yang dapat ditampilkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($usageHistory->hasPages())<div class="mt-4" data-asset-history-pagination>{{ $usageHistory->links() }}</div>@endif
</section>
@if($changes->isNotEmpty())
    <h2 class="text-xl font-semibold mt-8 mb-4">Riwayat administrasi aset</h2>
    <section class="panel space-y-3">@foreach($changes as $h)<div class="border-l-2 border-emerald-200 pl-5"><p class="text-xs text-slate-500">{{ $h->created_at->format('d-m-Y H:i') }}</p><strong>{{ ['registered'=>'Registrasi', 'updated'=>'Pembaruan informasi'][$h->event] ?? $h->event }}</strong><p>{{ $h->snapshot['actor'] ?? '' }}</p>@if(isset($h->snapshot['reason']))<p class="text-sm break-words">{{ $h->snapshot['reason'] }}</p>@endif</div>@endforeach</section>
@endif
