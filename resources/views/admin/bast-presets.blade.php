@extends('layout')
@section('content')
    @php($label = $type === 'return' ? 'BAP' : 'BAST')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div><h1>Master Preset {{ $label }}</h1>
            <p class="text-slate-500">Kelola draft {{ $type === 'return' ? 'pengembalian' : 'serah terima' }} yang dapat dipilih pada berita acara.</p></div>
        <a class="btn primary h-fit" href="{{ route('admin.bast-presets.create', $type) }}"><x-icon name="plus" />Tambah preset</a>
    </div>
    <div class="flex flex-wrap gap-2 mb-4">
        <a class="btn {{ $type === 'handover' ? 'primary' : '' }}" href="{{ route('admin.bast-presets.index', 'handover') }}">Draft BAST</a>
        <a class="btn {{ $type === 'return' ? 'primary' : '' }}" href="{{ route('admin.bast-presets.index', 'return') }}">Draft BAP</a>
    </div>
    <section class="panel mb-4">
        <h2 class="font-semibold">Standar Asetra (bawaan)</h2>
        <p class="text-sm text-slate-500">Draft standar selalu tersedia. Buat preset baru untuk menyesuaikan redaksinya.</p>
    </section>
    <section class="panel">
        <form method="get" class="asetra-filter-toolbar">
            <label class="asetra-filter-search">Cari preset<input type="search" name="q" value="{{ $search }}" placeholder="Nama preset"></label>
            <button class="btn">Cari</button>
        </form>
        <div class="asetra-table-wrap">
            <table class="w-full asetra-fit-table">
                <thead><tr><th>Nama draft</th><th>Revisi</th><th>Status</th><th>Terakhir diubah</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($records as $preset)
                        <tr>
                            <td data-label="Nama draft"><strong>{{ $preset->name }}</strong></td>
                            <td data-label="Revisi">{{ $preset->revision }}</td>
                            <td data-label="Status"><span class="dark-pill {{ $preset->active ? 'green' : 'grey' }}">{{ $preset->active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td data-label="Terakhir diubah">{{ $preset->updated_at->format('d-m-Y H:i') }}</td>
                            <td data-label="Aksi"><a class="btn" href="{{ route('admin.bast-presets.edit', [$type, $preset]) }}"><x-icon name="edit" />Edit</a></td>
                        </tr>
                    @empty
                        <tr class="asetra-empty-row"><td colspan="5">Belum ada preset {{ $label }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </section>
@endsection
