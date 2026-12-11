@extends('layout')
@section('content')
<div class="flex flex-wrap justify-between gap-3 mb-5">
    <div><h1>Pilih aset untuk {{ $type === 'return' ? 'BAP' : 'BAST' }}</h1>
        <p class="text-slate-500">Pilih aset utama, lalu tambahkan aset lain di formulir.</p></div>
    <a class="btn" href="{{ route($type === 'return' ? 'basts.returns' : 'basts.index') }}">Kembali</a>
</div>
<section class="panel space-y-3">
    <form method="get" class="asetra-filter-toolbar">
        <input type="hidden" name="type" value="{{ $type }}">
        <label class="asetra-filter-search">Cari aset<input type="search" name="q" value="{{ $search }}" placeholder="ID, nama, serial number"></label>
        <button class="btn">Cari</button>
    </form>
    @forelse ($assets as $asset)
        @if (App\Services\Access::canPrepareBast(auth()->user(), $asset))
            <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-3">
                <div><strong>{{ $asset->name }}</strong><p class="text-sm">{{ $asset->inventory_id }} · {{ $asset->opd->name }}</p></div>
                <a class="btn" href="{{ route('basts.create', $asset) }}">Pilih aset</a>
            </div>
        @endif
    @empty
        <p>Belum ada aset yang bisa diajukan.</p>
    @endforelse
    {{ $assets->links() }}
</section>
@endsection
