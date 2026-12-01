@extends('layout') @section('content')
    <h1>
        BAST & pengembalian</h1>
    <p class="text-slate-400 mb-6">Buat BAST melalui halaman detail aset. Riwayat dokumen tetap tersimpan.</p>
    <section class="panel overflow-auto">
        <table class="w-full">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Jenis</th>
                    <th>Aset</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Persetujuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($basts as $b)
                    <tr>
                        <td><a class="text-emerald-700" href="{{ route('basts.show', $b) }}">{{ $b->number }}</a></td>
                        <td>{{ $b->type === 'return' ? 'Pengembalian' : 'Serah terima' }}</td>
                        <td>{{ $b->snapshot['asset']['name'] }}</td>
                        <td>{{ $b->occurred_at->format('d-m-Y') }}</td>
                        <td>{{ $b->status }}</td>
                        <td>{{ $b->approvalCount() }}/{{ count($b->signerSlots()) }}</td>
                </tr>@empty<tr>
                        <td colspan="6">Belum ada BAST.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-6">{{ $basts->links() }}</div>
    </section>
@endsection
