@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Manajemen pengguna</h1>
            <p class="text-slate-500">Kelola akun, fungsi, hak akses dan kata sandi pengguna.</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <a class="btn" href="{{ route('imports.form', 'users') }}"><x-icon name="download" />Impor Excel</a>
            <a class="btn" href="{{ route('admin.users.export', ['q' => $q, 'sort' => $sort, 'dir' => $dir]) }}"><x-icon name="download" />Ekspor CSV</a>
            <a class="btn primary" href="{{ route('admin.users.create') }}"><x-icon name="plus" />Tambah pengguna</a>
        </div>
    </div>
    <div class="panel !p-0 overflow-hidden">
        @include('admin.table-filter', [
            'listRoute' => 'admin.users.index',
            'placeholder' => 'Nama, email, NIP, jabatan, Unit Kerja',
        ])
        <div class="asetra-table-wrap">
            <table class="w-full asetra-fit-table asetra-master-table">
                <thead><tr><th><a href="{{ route('admin.users.index', ['q'=>$q,'per_page'=>$perPage,'sort'=>'name','dir'=>$sort === 'name' && $dir === 'asc' ? 'desc' : 'asc']) }}">Pengguna ↕</a></th>
                    <th><a href="{{ route('admin.users.index', ['q'=>$q,'per_page'=>$perPage,'sort'=>'opd','dir'=>$sort === 'opd' && $dir === 'asc' ? 'desc' : 'asc']) }}">Unit Kerja ↕</a></th>
                    <th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($records as $person)
                        <tr>
                            <td data-label="Pengguna"><strong>{{ $person->name }}</strong>
                                <small class="asetra-cell-note">{{ $person->email }}</small></td>
                            <td data-label="Unit Kerja"><span class="asetra-clip-two" title="{{ $person->opd?->name ?? '—' }}">{{ $person->opd?->name ?? '—' }}</span>
                                @if($person->additionalAssignments->count())<small class="asetra-cell-note">+{{ $person->additionalAssignments->count() }} penugasan</small>@endif</td>
                            <td data-label="Status"><span class="{{ $person->active ? 'text-emerald-700' : 'text-slate-500' }}">{{ $person->active ? 'Aktif' : 'Nonaktif' }}</span>
                                <small class="asetra-cell-note">{{ ucfirst($person->role) }}</small></td>
                            <td data-label="Aksi"><div class="asetra-row-actions"><a class="btn" href="{{ route('admin.users.edit', $person) }}">Detail / Edit</a>
                                @if($person->active)
                                    <form method="post" action="{{ route('admin.users.password-reset', $person) }}">@csrf<button class="btn" type="submit">Kirim reset</button></form>
                                @endif
                            </div></td>
                        </tr>
                    @empty<tr class="asetra-empty-row"><td colspan="4" class="text-center">Tidak ada pengguna sesuai filter.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination')
    </div>
@endsection
