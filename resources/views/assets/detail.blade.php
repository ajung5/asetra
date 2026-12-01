<link rel="stylesheet" href="{{ asset('css/asset-inventory.css') }}?v={{ config('asetra.version') }}">
@php($canManage = auth()->user()->admin() || auth()->user()->hasFunctionInOpd('manager', (int) $asset->opd_id))
<div class="flex flex-wrap justify-between gap-3 mb-6">
    <div><p class="text-emerald-700">{{ $asset->inventory_id }}</p><h1 class="asset-name"><x-asset-icon :asset="$asset" />{{ $asset->name }}</h1>@include('assets.status')</div>
    <div class="flex flex-wrap gap-2 items-center">
        @if($canManage)<a class="btn" target="_top" href="{{ route('assets.edit', $asset) }}"><x-icon name="edit" />Edit</a>@endif
        @if(App\Services\Access::canPrepareBast(auth()->user(), $asset) && !$asset->archived)
            <a class="btn primary" target="_top" href="{{ route('basts.create', $asset) }}"><x-icon name="file" />{{ $asset->holder_id ? 'Buat pengembalian' : 'Buat BAST' }}</a>
        @endif
    </div>
</div>
<section class="panel mb-6">
    <h2 class="text-xl font-semibold mb-4">Pengguna aset saat ini</h2>
    @if($asset->holder_id)
        <p class="font-semibold">{{ $asset->holder?->name ?? 'Pengguna tidak ditemukan' }}</p>
        <p class="text-sm text-slate-500">OPD pengguna aktif: {{ App\Models\Opd::find($asset->holderOpdId())?->name ?? '—' }}</p>
    @else
        <p>Belum ada pengguna aktif.</p>
    @endif
    <p class="text-sm text-slate-500 mt-2">OPD pemilik: {{ $asset->opd->name }}</p>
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
    <div class="panel"><img alt="QR pelacakan aset" src="data:image/svg+xml;base64,{{ base64_encode(App\Services\Qr::svg(route('track', $asset->uuid))) }}">
        <p class="text-xs text-slate-400 mt-3">Pemindaian QR memerlukan login dan hak akses.</p>
        <form method="post" action="{{ route('assets.labels') }}" target="_blank" class="mt-4">@csrf<input type="hidden" name="ids[]" value="{{ $asset->id }}"><button class="btn w-full"><x-icon name="qr" />Cetak stiker</button></form>
    </div>
</div>
<h2 class="text-xl font-semibold mt-8 mb-4">Riwayat pengguna aset</h2>
<section class="panel">
    <p class="text-sm text-slate-500 mb-4">Riwayat serah terima dan pengembalian yang telah selesai. Identitas mengikuti snapshot BAST, bukan profil saat ini.</p>
    <div class="overflow-auto"><table class="w-full asset-compact"><thead><tr><th>Tanggal BAST</th><th>Transaksi</th><th>Pengguna</th><th>OPD pengguna</th><th>Nomor BAST</th></tr></thead><tbody>
        @forelse($usageHistory as $record)
            <tr><td>{{ $record->occurred_at->format('d-m-Y') }}</td><td>{{ $record->type === 'return' ? 'Pengembalian' : 'Serah terima' }}</td>
                <td>{{ $record->snapshot['user']['name'] ?? '—' }}<div class="text-xs text-slate-500">{{ $record->snapshot['user']['position'] ?? '—' }}</div></td>
                <td>{{ $record->snapshot['holder_opd']['name'] ?? $record->snapshot['opd']['name'] ?? '—' }}</td>
                <td>@if(App\Services\Access::canViewBast(auth()->user(), $record))<a class="text-emerald-700 underline" target="_top" href="{{ route('basts.show', $record) }}">{{ $record->number }}</a>@else{{ $record->number }}@endif</td></tr>
        @empty<tr><td colspan="5">Belum ada riwayat pengguna yang dapat ditampilkan.</td></tr>@endforelse
    </tbody></table></div><div class="mt-4">{{ $usageHistory->links() }}</div>
</section>
@if($changes->isNotEmpty())
    <h2 class="text-xl font-semibold mt-8 mb-4">Riwayat administrasi aset</h2>
    <section class="panel space-y-3">@foreach($changes as $h)<div class="border-l-2 border-emerald-200 pl-5"><p class="text-xs text-slate-500">{{ $h->created_at->format('d-m-Y H:i') }}</p><strong>{{ ['registered'=>'Registrasi', 'updated'=>'Pembaruan informasi'][$h->event] ?? $h->event }}</strong><p>{{ $h->snapshot['actor'] ?? '' }}</p></div>@endforeach</section>
@endif
