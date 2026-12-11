<section class="panel mt-6" aria-labelledby="asset-photos-title">
    <h2 class="font-semibold text-xl mb-2" id="asset-photos-title">Foto aset</h2>
    @if (empty($asset->photo_ids))
        <p class="text-sm text-slate-500">Belum ada foto aset.</p>
    @else
        <div class="asset-photo-grid">
            @foreach ($asset->photo_ids as $id)
                <a href="{{ route('assets.photo', [$asset, $id]) }}" target="_blank" rel="noopener noreferrer">
                    <img src="{{ route('assets.photo', [$asset, $id]) }}" alt="Foto aset {{ $loop->iteration }}" loading="lazy">
                    <span class="text-sm">Foto {{ $loop->iteration }}</span>
                </a>
            @endforeach
        </div>
    @endif
</section>
