@extends('layout')
@section('content')
    <h1>Audit log</h1>
    <p class="mb-5 text-slate-500">30 aktivitas terakhir. Riwayat hanya dapat dibaca oleh administrator.</p>
    <section class="panel overflow-auto">
        <table class="w-full">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Aktor</th>
                    <th>Aksi</th>
                    <th>Data</th>
                </tr>
            </thead>
            <tbody>
                @forelse($audits as $log)
                    <tr>
                        <td>{{ $log->created_at }}</td>
                        <td>{{ $log->actor_id }}</td>
                        <td>{{ $log->action }}</td>
                        <td>{{ json_encode($log->data) }}</td>
                    </tr>
                @empty<tr>
                        <td colspan="4">Belum ada aktivitas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
