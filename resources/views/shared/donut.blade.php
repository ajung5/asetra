@php
    $ringTotal = max(0, (int) $ringTotal);
    $ringGreen = max(0, min($ringTotal, (int) $ringGreen));
    $ringPercent = $ringTotal ? round(100 * $ringGreen / $ringTotal, 3) : 0;
@endphp
<svg class="dark-ring" role="img" aria-label="{{ $ringTitle }}: {{ $ringTotal }}; {{ $ringGreenLabel }}: {{ $ringGreen }}" viewBox="0 0 144 144" xmlns="http://www.w3.org/2000/svg">
    <circle cx="72" cy="72" r="57" fill="none" stroke="{{ $ringTotal ? '#9698ff' : '#354057' }}" stroke-width="17"/>
    @if($ringPercent > 0)
        <circle cx="72" cy="72" r="57" fill="none" stroke="#45cfa4" stroke-width="17" pathLength="100" stroke-dasharray="{{ $ringPercent }} {{ 100 - $ringPercent }}" transform="rotate(-90 72 72)"/>
    @endif
    <text x="72" y="73" class="ring-number" text-anchor="middle" @if($ringTotal >= 100000) textLength="75" lengthAdjust="spacingAndGlyphs" @endif>{{ $ringTotal }}</text>
    <text x="72" y="91" class="ring-label" text-anchor="middle">{{ $ringTitle }}</text>
</svg>
