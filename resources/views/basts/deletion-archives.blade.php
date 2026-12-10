@extends('layout')
@section('content')
    <div class="dark-hero">
        <div>
            <p class="dark-eyebrow">Asetra / Administrasi</p>
            <h1>Arsip penghapusan BAST/BAP</h1>
            <p>Arsip per kelompok penghapusan. Pulihkan hanya jika data aset dan transaksi belum berubah.</p>
        </div>
        <a class="btn" href="{{ route('basts.index') }}">Kembali</a>
    </div>
    <section class="panel space-y-4">
        @forelse ($archives as $archive)
            <article class="border rounded p-4 space-y-2">
                <h2 class="font-semibold">Arsip #{{ $archive->id }} · {{ $archive->document_count }} dokumen</h2>
                @php
                    $deletedBy = json_decode($archive->actor_snapshot ?? 'null', true);
                    $restoredBy = json_decode($archive->restored_actor_snapshot ?? 'null', true);
                @endphp
                <p>{{ $archive->created_at }} · ID Admin {{ $archive->actor_id }}
                    @if (filled($deletedBy['name'] ?? null))
                        · {{ $deletedBy['name'] }}
                    @else
                        · Identitas historis tidak tersedia
                    @endif
                </p>
                <ul class="text-sm list-disc pl-5">
                    @foreach (json_decode($archive->document_refs, true) ?? [] as $document)
                        <li>{{ $document['type'] === 'return' ? 'BAP' : 'BAST' }} {{ $document['number'] }} · Aset {{ $document['asset'] }}</li>
                    @endforeach
                </ul>
                <p>Alasan: {{ $archive->reason }}</p>
                @if ($archive->restored_at)
                    <p>Dipulihkan: {{ $archive->restored_at }} · ID Admin {{ $archive->restored_by ?? '—' }}
                        @if (filled($restoredBy['name'] ?? null))
                            · {{ $restoredBy['name'] }}
                        @else
                            · Identitas historis tidak tersedia
                        @endif
                    </p>
                @else
                    <details>
                        <summary class="cursor-pointer font-semibold">Pulihkan kelompok dokumen</summary>
                        <form method="post" action="{{ route('basts.archives.restore', $archive->id) }}" class="space-y-3 mt-3">
                            @csrf
                            <label>Alasan pemulihan<textarea name="reason" required minlength="5" maxlength="1000"></textarea></label>
                            <label>Ketik PULIHKAN BAST<input name="confirmation" required pattern="PULIHKAN BAST" autocomplete="off"></label>
                            <label>Password Admin<input type="password" name="password" required maxlength="1024" autocomplete="current-password"></label>
                            <button class="btn" type="submit">Konfirmasi pemulihan</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <p>Belum ada arsip penghapusan.</p>
        @endforelse
        @include('admin.pagination', ['records' => $archives])
    </section>
@endsection
