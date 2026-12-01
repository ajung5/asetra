@extends('layout') @section('content')
    <div class="flex justify-between flex-wrap gap-3 mb-6">
        <div>
            <p class="text-emerald-700">{{ $asset->inventory_id }}</p>
            <h1 class="asset-name"><x-asset-icon :asset="$asset" />{{ $asset->name }}</h1>
        </div>
        @if (auth()->user()->admin() || auth()->user()->hasFunctionInOpd('manager', (int) $asset->opd_id))
            <div class="flex gap-2"><a class="btn" href="{{ route('assets.edit', $asset) }}"><x-icon
                        name="edit" />Edit</a><a class="btn primary" href="{{ route('basts.create', $asset) }}"><x-icon
                        name="file" />Buat BAST</a></div>
        @endif
    </div>
    <div class="grid lg:grid-cols-[1fr_240px] gap-6">
        <section class="panel grid md:grid-cols-3 gap-6">
            @foreach (config('asset_fields') as $f => $label)
                <div>
                    <p class="text-xs text-slate-400 uppercase mb-1">{{ $label }}</p>
                    <div class="break-words">
                        @if ($f === 'opd_id')
                            {{ $asset->opd->name }}
                        @elseif($f === 'holder_id')
                            {{ $asset->holder?->name ?? 'Belum ditetapkan' }}
                        @elseif($f === 'acquired_at')
                            {{ $asset->acquired_at->format('d-m-Y') }}@else{{ $asset->$f }}
                        @endif
                    </div>
                </div>
            @endforeach
        </section>
        <div class="panel"><img alt="QR pelacakan aset"
                src="data:image/svg+xml;base64,{{ base64_encode(App\Services\Qr::svg(route('track', $asset->uuid))) }}">
            <p class="text-xs text-slate-400 mt-3">Pemindaian QR memerlukan login dan hak akses.</p>
            <form method="post" action="{{ route('assets.labels') }}" target="_blank" class="mt-4">@csrf<input
                    type="hidden" name="ids[]" value="{{ $asset->id }}"><button class="btn w-full"><x-icon
                        name="qr" />Cetak stiker</button></form>
        </div>
    </div>
    @if ($asset->holder_id)
        <div class="panel mt-6">
            <p class="text-xs text-slate-500">OPD pengguna aktif (berdasarkan BAST)</p>
            <strong>{{ App\Models\Opd::find($asset->holderOpdId())?->name ?? '—' }}</strong>
        </div>
    @endif
    <h2 class="text-xl font-semibold mt-8 mb-4">
        Riwayat aset & pengguna</h2>
    <div class="panel space-y-5">
        @foreach ($asset->histories()->latest()->get() as $h)
            <div class="border-l-2 border-emerald-200 pl-5">
                <p class="text-xs text-slate-400">{{ $h->created_at->format('d-m-Y H:i') }}</p>
                <strong>{{ ['handover' => 'Serah terima', 'return' => 'Pengembalian', 'registered' => 'Registrasi', 'updated' => 'Pembaruan informasi'][$h->event] ?? $h->event }}</strong>
                @if (
                    $h->bast_id &&
                        (auth()->user()->admin() ||
                            auth()->user()->hasFunctionInOpd('manager', (int) $asset->opd_id) ||
                            auth()->user()->hasFunctionInOpd('responsible', (int) $asset->opd_id)))
                    <p>{{ $h->snapshot['user']['name'] ?? '' }} · <a class="text-emerald-700"
                            href="{{ route('basts.show', $h->bast_id) }}">Lihat BAST</a></p>
                @endif
            </div>
        @endforeach
    </div>
@endsection
