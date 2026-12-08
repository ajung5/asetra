@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-3 mb-6">
        <div><p class="text-emerald-700">{{ $asset->inventory_id }}</p><h1>Lifecycle aset</h1><p>{{ $asset->name }} · {{ $asset->opd->name }}</p></div>
        <div class="flex flex-wrap gap-2 items-center">
            <a class="btn h-fit" href="{{ route('assets.disposals.index') }}">Daftar usulan BMD</a>
            <a class="btn h-fit" href="{{ route('assets.show', $asset) }}">Kembali ke detail</a>
        </div>
    </div>
    <section class="panel mb-6">
        <h2 class="text-xl font-semibold mb-3">Status saat ini</h2>
        @include('assets.status')
        <p class="text-sm text-slate-500 mt-3">Arsip dan koreksi pencatatan bukan penghapusan administratif BMD. Usulan maupun verifikasi di aplikasi tidak menggantikan persetujuan pejabat yang berwenang.</p>
        @if($blocked)<p class="mt-3 text-sm text-red-700">Aset masih digunakan atau memiliki BAST pending. Selesaikan pengembalian / BAST dahulu.</p>@endif
        @if($asset->ever_bast)<p class="mt-2 text-sm">Riwayat BAST pernah tercatat; hapus data diblokir. Riwayat tetap dipertahankan.</p>@endif
        @if($proposal)<p class="mt-3">Usulan #{{ $proposal->id }}: {{ $proposal->kind === 'destruction' ? 'Pemusnahan fisik' : 'Penghapusan administratif' }} — {{ $proposal->reason }}</p>@endif
    </section>
    <div class="grid md:grid-cols-2 gap-4 mb-6">
        @forelse($actions as $action => $label)
            <section class="panel" id="lifecycle-{{ $action }}">
                <h2 class="text-lg font-semibold mb-3">{{ $label }}</h2>
                @if($action === 'delete')<p class="text-sm mb-3">Hanya untuk kesalahan pencatatan tanpa riwayat BAST atau usulan BMD. Data masih dapat dipulihkan.</p>@endif
                @if($action === 'restore')<p class="text-sm mb-3">Data dipulihkan ke arsip. Aktifkan kembali secara terpisah.</p>@endif
                @if($action === 'purge')<p class="text-sm text-red-700 mb-3">Data inventaris dihapus permanen. Tombstone dan riwayat administrasi disimpan dalam audit.</p>@endif
                @if($action === 'finalize')<p class="text-sm mb-3">Catat pelaksanaan yang telah didukung persetujuan dan berita acara sah. Jangan gunakan tindakan ini untuk menyetujui pemusnahan secara administratif.</p>@endif
                <form method="post" action="{{ route('assets.lifecycle.update', [$asset, $action]) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $asset->lifecycle_revision }}">
                    @if(in_array($action,['verify','reject','finalize']))<input type="hidden" name="proposal_id" value="{{ $proposal->id }}">@endif
                    <label>Alasan / catatan<textarea name="reason" required minlength="5" maxlength="1000"></textarea></label>
                    @if($action === 'propose')
                        <label>Jenis usulan<select name="kind" required>
                            @if($asset->lifecycleState() !== 'destroyed')<option value="destruction">Pemusnahan fisik BMD</option>@endif
                            <option value="disposal">Penghapusan administratif BMD</option>
                        </select></label>
                    @elseif($action === 'purge')
                        <label>Ketik HAPUS PERMANEN<input name="confirmation" required autocomplete="off"></label>
                    @elseif($action === 'finalize')
                        <label>Nomor surat persetujuan<input name="approval_number" required maxlength="150"></label>
                        <label>Nomor berita acara<input name="minutes_number" required maxlength="150"></label>
                        <label>Tanggal pelaksanaan<input type="date" name="performed_at" max="{{ now()->toDateString() }}" required></label>
                        <label>Metode / dasar pelaksanaan<input name="method" maxlength="300" required></label>
                        <label>Petugas pelaksana<input name="operator" maxlength="300" required></label>
                        <label>Kondisi terakhir<select name="condition" required>@foreach(['Baik','Rusak ringan','Rusak berat'] as $c)<option @selected($asset->condition === $c)>{{ $c }}</option>@endforeach</select></label>
                        <label>Dokumen persetujuan dan BA (gabungkan dalam satu PDF, maks. 2 MB)<input type="file" name="document" accept="application/pdf" required></label>
                        <label>Foto dokumentasi (JPG / PNG, maks. 2 MB)<input type="file" name="photo" accept="image/jpeg,image/png" @if($proposal?->kind === 'destruction') required @endif></label>
                        <label>Catatan tambahan<textarea name="note" maxlength="1500"></textarea></label>
                        <label>Ketik CATAT PELAKSANAAN<input name="confirmation" required autocomplete="off"></label>
                    @endif
                    <button type="submit" class="btn {{ in_array($action,['delete','purge','reject']) ? 'text-red-700' : 'primary' }}">{{ $label }}</button>
                </form>
            </section>
        @empty
            <section class="panel">Tidak ada tindakan tersedia untuk status dan kewenangan akun saat ini.</section>
        @endforelse
    </div>
    <section class="panel">
        <h2 class="text-xl font-semibold mb-4">Riwayat proses BMD</h2>
        @if($selectedProposal > 0)
            <p class="text-sm mb-3">Menampilkan usulan #{{ $selectedProposal }}.
                <a class="underline" href="{{ route('assets.lifecycle', $asset) }}">Lihat seluruh riwayat</a>
            </p>
        @endif
        @forelse($disposals as $d)
            <article class="border-b py-4 space-y-2" id="disposal-{{ $d->id }}">
                <strong>#{{ $d->id }} · {{ $d->kind === 'destruction' ? 'Pemusnahan fisik' : 'Penghapusan administratif' }}</strong>
                <p>Status: {{ ['pending'=>'Menunggu verifikasi','verified'=>'Terverifikasi','rejected'=>'Ditolak / dibatalkan','finalized'=>'Pelaksanaan tercatat'][$d->status] ?? $d->status }}</p>
                <p>{{ $d->created_at->format('d-m-Y H:i') }} · Pengusul ID {{ $d->proposed_by }} · {{ $d->reason }}</p>
                @if($d->reviewed_by)<p>Verifikator ID {{ $d->reviewed_by }} · {{ $d->reviewed_at?->format('d-m-Y H:i') }} · {{ $d->review_note }}</p>@endif
                @if($d->record)
                    <p>Pelaksana pencatatan ID {{ $d->finalized_by }} · {{ $d->finalized_at?->format('d-m-Y H:i') }}</p>
                    @foreach(['approval_number'=>'Surat persetujuan','minutes_number'=>'Berita acara','performed_at'=>'Tanggal pelaksanaan','method'=>'Metode','operator'=>'Petugas','condition'=>'Kondisi','reason'=>'Alasan','note'=>'Catatan'] as $key=>$field)
                        <p class="break-words">{{ $field }}: {{ $d->record[$key] ?? '—' }}</p>
                    @endforeach
                    @foreach($d->evidence as $e)
                        <p><a class="text-emerald-700 underline" href="{{ route('assets.lifecycle.evidence', [$asset,$e->id]) }}">Unduh {{ $e->kind === 'photo' ? 'foto' : 'dokumen' }} ({{ number_format($e->size / 1024,1) }} KB)</a></p>
                    @endforeach
                @endif
            </article>
        @empty
            <p>Belum ada usulan BMD.</p>
        @endforelse
        {{ $disposals->links() }}
    </section>
@endsection
