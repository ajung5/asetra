@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Manajemen pengguna</h1>
            <p class="text-slate-500">Kelola akun, fungsi, hak akses dan kata sandi pengguna.</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <a class="btn" href="{{ route('imports.form', 'users') }}"><x-icon name="download" />Impor Excel</a>
            <a class="btn primary" href="{{ route('admin.users.create') }}"><x-icon name="plus" />Tambah pengguna</a>
        </div>
    </div>
    <div class="panel !p-0 overflow-hidden">
        @include('admin.table-filter', [
            'listRoute' => 'admin.users.index',
            'placeholder' => 'Nama, email, NIP, jabatan, Unit Kerja',
        ])
        <div class="overflow-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        @include('admin.table-head', ['listRoute' => 'admin.users.index'])<th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $person)
                        <tr>
                            <td>{{ $person->name }}</td>
                            <td>{{ $person->email }}</td>
                            <td>{{ $person->nip ?: '—' }}</td>
                            <td>{{ $person->position ?: '—' }}</td>
                            <td>{{ $person->opd?->name ?? '—' }} @foreach ($person->additionalAssignments as $assignment)
                                    <div class="text-xs text-slate-500">+ {{ $assignment->opd->name }} ·
                                        {{ $assignment->position }} · {{ implode(', ', $assignment->functions ?? []) }}
                                    </div>
                                @endforeach
                            </td>
                            <td>{{ ucfirst($person->role) }}</td>
                            <td>{{ implode(', ', array_map(fn($f) => ['manager' => 'Pengelola', 'holder' => 'Pengguna', 'responsible' => 'Penanggung jawab'][$f] ?? $f, $person->functions ?? [])) ?: '—' }}
                            </td>
                            <td><span
                                    class="{{ $person->active ? 'text-emerald-700' : 'text-slate-500' }}">{{ $person->active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td><div class="flex flex-wrap gap-2"><a class="btn" href="{{ route('admin.users.edit', $person) }}">Edit</a>
                                @if($person->active)
                                    <form method="post" action="{{ route('admin.users.password-reset', $person) }}">@csrf<button class="btn" type="submit">Kirim link reset</button></form>
                                @endif
                            </div></td>
                        </tr>
                    @empty<tr>
                            <td colspan="9" class="text-center">Tidak ada pengguna sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination')
    </div>
@endsection
