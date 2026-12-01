@if(!$asset->isOperational())
    <span class="asset-state asset-state-archived">{{ App\Services\AssetLifecycle::STATES[$asset->lifecycleState()] ?? 'Nonaktif' }}</span>
    @if($asset->holder_id)<span class="text-xs"> · Masih dipegang pengguna</span>@endif
@elseif($asset->holder_id)
    <span class="asset-state asset-state-used">Digunakan</span>
@else
    <span class="asset-state asset-state-free">Tersedia</span>
@endif
