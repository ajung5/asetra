@if(!$asset->isOperational())
    @php($state = $asset->lifecycleState())
    <span class="asset-state dark-pill {{ in_array($state, ['disposal_pending', 'disposal_verified'], true) ? 'amber' : (in_array($state, ['deleted','destroyed','disposed'], true) ? 'red' : 'grey') }}">{{ App\Services\AssetLifecycle::STATES[$state] ?? 'Nonaktif' }}</span>
    @if($asset->holder_id)<span class="text-xs"> · Masih dipegang pengguna</span>@endif
@elseif($asset->holder_id)
    <span class="asset-state asset-state-used">Digunakan</span>
@else
    <span class="asset-state asset-state-free">Tersedia</span>
@endif
