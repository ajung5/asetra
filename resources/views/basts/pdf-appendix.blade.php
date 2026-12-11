@php
    $columns = App\Services\BastAppendix::COLUMNS;
    $rows = App\Services\BastAppendix::rows($items);
    [$sender, $recipient] = App\Services\BastAppendix::parties($bast);
@endphp
<section class="asset-appendix" data-layout="asset-appendix">
    <div class="appendix-title">{{ App\Services\BastAppendix::title($bast) }}</div>
    <table class="appendix-meta" data-layout="appendix-meta">
        <colgroup><col style="width: 60%;"><col style="width: 40%;"></colgroup>
        <tr><td>Nomor: {{ $bast->number }}</td><td class="appendix-right">Tanggal: {{ $bast->occurred_at->format('d-m-Y') }}</td></tr>
    </table>
    @if ($bast->status !== 'completed')
        <div class="appendix-stamp">{{ ($bast->snapshot['preview'] ?? false) ? 'PREVIEW — BUKAN DOKUMEN RESMI' : ($bast->status === 'cancelled' ? 'DIBATALKAN' : 'DRAFT — MENUNGGU PERSETUJUAN') }}</div>
    @endif
    <div class="appendix-section-title">{{ $bast->type === 'return' ? 'RINCIAN BARANG YANG DIKEMBALIKAN' : 'RINCIAN BARANG YANG DISERAHTERIMAKAN' }}</div>
    <table class="appendix-table" data-layout="appendix-table">
        <colgroup>
            @foreach ($columns as $width)
                <col style="width: {{ $width / array_sum($columns) * 100 }}%;">
            @endforeach
        </colgroup>
        <thead><tr>
            @foreach ($columns as $label => $width)
                <th style="width: {{ $width / array_sum($columns) * 100 }}%;">{{ $label }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr data-layout="appendix-asset">
                    @foreach ($row as $lines)
                        <td class="{{ in_array($loop->index, [0, 2, 3, 4, 5, 6], true) ? 'appendix-center' : '' }}">
                            @php($isNameColumn = $loop->index === 1)
                            @foreach ($lines as $line)
                                @if (!$loop->first)<br>@endif
                                @if ($isNameColumn && $loop->first)
                                    <strong class="appendix-asset-name">{{ $line }}</strong>
                                @else
                                    {{ $line }}
                                @endif
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="appendix-notes-signatures">
        <div class="appendix-section-title">Catatan pemeriksaan dan tindak lanjut yang disepakati:</div>
        @if (filled($bast->snapshot['appendix_notes'] ?? null))
            <div class="appendix-note-text" data-layout="appendix-notes">{{ $bast->snapshot['appendix_notes'] }}</div>
        @else
            <div class="appendix-note-line"></div><div class="appendix-note-line"></div>
        @endif
        <table class="appendix-signatures" data-layout="appendix-signatures">
            <tr><td><strong>PIHAK PENYERAH</strong><br>Yang Menyerahkan</td><td><strong>PIHAK PENERIMA</strong><br>Yang Menerima</td></tr>
            <tr><td class="appendix-sign-space"></td><td class="appendix-sign-space"></td></tr>
            <tr><td><strong>{{ $sender['name'] ?? '—' }}</strong><br>NIP. {{ $sender['nip'] ?? '—' }}<br>{{ $sender['position'] ?? '—' }}</td>
                <td><strong>{{ $recipient['name'] ?? '—' }}</strong><br>NIP. {{ $recipient['nip'] ?? '—' }}<br>{{ $recipient['position'] ?? '—' }}</td></tr>
        </table>
    </div>
</section>
