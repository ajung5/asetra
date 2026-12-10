@extends('layout')
@section('content')
    <link rel="stylesheet" href="{{ asset('css/asset-disposals.css') }}?v={{ config('asetra.version') }}-1">
    <div class="dark-hero">
        <div>
            <p class="dark-eyebrow">Asetra / Proses BMD</p>
            <h1>Pemusnahan &amp; Penghapusan</h1>
            <p class="text-slate-500">Pantau usulan dan riwayat pelaksanaan sesuai kewenangan Unit Kerja.</p>
        </div>
        <a class="btn h-fit" href="{{ route('assets.index') }}"><x-icon name="box" />Buka inventaris</a>
    </div>
    <div class="dark-stats">
        @foreach($statuses as $value => $label)
            <div class="panel dark-stat">
                <div class="dark-stat-top"><span>{{ $label }}</span><span class="dark-iconbox {{ ['pending'=>'amber','verified'=>'blue','finalized'=>'green','rejected'=>''][$value] }}"><x-icon name="{{ ['pending'=>'history','verified'=>'check','finalized'=>'file','rejected'=>'arrow-left'][$value] }}" /></span></div>
                <div class="dark-stat-value">{{ number_format($summary[$value], 0, ',', '.') }}</div>
                @if($value === 'finalized')
                    <p class="dark-stat-note">{{ $finalized['destruction'] }} dimusnahkan · {{ $finalized['disposal'] }} dihapus administratif</p>
                @endif
                <p class="dark-stat-note"><a class="underline" href="{{ route('assets.disposals.index', ['status' => $value]) }}">Lihat usulan</a></p>
            </div>
        @endforeach
    </div>
    <section class="panel dark-list-panel">
        <div class="dark-table-head">
            <div><h2>Daftar usulan BMD</h2><p>Usulan aktif dan riwayat. Ringkasan di atas mencakup seluruh usulan yang boleh Anda akses.</p></div>
        </div>
        <form method="get" action="{{ route('assets.disposals.index') }}" class="dark-filter asetra-filter-toolbar">
            <label class="asetra-filter-search">Pencarian<input type="search" name="q" maxlength="150" value="{{ $q }}" placeholder="Nama aset, ID, IMEI, kategori, Unit Kerja"></label>
            <label>Jenis usulan<select name="kind">
                <option value="">Semua jenis</option>
                @foreach($kinds as $value => $label)
                    <option value="{{ $value }}" @selected($kind === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Status<select name="status">
                <option value="">Semua status</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <div class="opd-filter-field" data-opd-picker>
                <label for="disposal-opd" data-opd-label>Unit Kerja</label>
                <select id="disposal-opd" name="opd_id" data-opd-select>
                    <option value="">Semua Unit Kerja</option>
                    @foreach($opds as $opd)
                        <option value="{{ $opd->id }}" @selected($opdId === (int)$opd->id)>{{ $opd->name }}</option>
                    @endforeach
                </select>
            </div>
            <label class="asetra-filter-page-size">Per halaman<select name="per_page">
                @foreach([10,25,50,100] as $size)
                    <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                @endforeach
            </select></label>
            <div class="asetra-filter-actions">
                <button type="submit" class="btn primary">Terapkan</button>
                <a class="btn" href="{{ route('assets.disposals.index') }}">Reset</a>
            </div>
        </form>
        <div class="asetra-table-wrap">
            <table class="w-full asetra-fit-table disposal-table">
                <thead><tr>
                    <th scope="col">Aset / ID</th><th scope="col">Unit Kerja pemilik</th>
                    <th scope="col">Usulan / Pengusul</th><th scope="col">Status</th><th scope="col">Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse($records as $record)
                        @php($action = $actions[$record->id] ?? null)
                        <tr>
                            <td data-label="Aset / ID"><div class="asetra-cell-primary">
                                <x-asset-icon :asset="$record->asset" />
                                <span class="asetra-cell-text"><strong>{{ $record->asset->name }}</strong>
                                    <small>ID {{ $record->asset->inventory_id }} @if($record->asset->imei) · IMEI {{ $record->asset->imei }} @endif</small>
                                    <small>{{ $record->asset->category }}</small>
                                </span>
                            </div></td>
                            <td data-label="Unit Kerja pemilik">{{ $record->asset->opd->name }}</td>
                            <td data-label="Usulan / Pengusul">
                                <strong>#{{ $record->id }} · {{ $kinds[$record->kind] ?? $record->kind }}</strong>
                                <small class="asetra-cell-note">{{ $record->created_at->format('d-m-Y H:i') }} · {{ $record->proposer?->name ?? '—' }}</small>
                            </td>
                            <td data-label="Status">
                                <span class="dark-pill {{ ['pending'=>'amber','verified'=>'blue','finalized'=>'green','rejected'=>'red'][$record->status] ?? 'grey' }}">
                                    {{ $record->status === 'finalized' ? ($record->kind === 'destruction' ? 'Dimusnahkan' : 'Dihapus administratif') : ($statuses[$record->status] ?? $record->status) }}
                                </span>
                            </td>
                            <td data-label="Aksi">
                                <div class="asetra-row-actions">
                                    @if($action)
                                        <a class="btn primary" href="{{ route('assets.lifecycle', ['asset'=>$record->asset, 'proposal'=>$record->id]) }}#lifecycle-{{ $action }}">{{ ['verify'=>'Verifikasi','finalize'=>'Catat pelaksanaan','reject'=>'Tinjau / tolak'][$action] }}</a>
                                    @endif
                                    <a class="btn" href="{{ route('assets.lifecycle', ['asset'=>$record->asset, 'proposal'=>$record->id]) }}#disposal-{{ $record->id }}">Detail</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="asetra-empty-row"><td colspan="5" class="text-center">Tidak ada usulan BMD sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="dark-pagination">@include('admin.pagination')</div>
    </section>
    <p class="text-xs text-slate-500 mt-4">Verifikasi dalam aplikasi tidak menggantikan persetujuan resmi pejabat yang berwenang. Pencatatan pelaksanaan membutuhkan dokumen pendukung yang sah.</p>
@endsection
