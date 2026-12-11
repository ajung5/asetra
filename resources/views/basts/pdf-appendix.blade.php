@php
    $columns = App\Services\BastAppendix::COLUMNS;
    $rows = App\Services\BastAppendix::rows($items);
    [$sender, $recipient] = App\Services\BastAppendix::parties($bast);
@endphp
<section class="asset-appendix" data-layout="asset-appendix">
    <div class="appendix-title">{{ App\Services\BastAppendix::title($bast) }}<br>{{ App\Services\BastAppendix::subtitle($bast) }}</div>
    <table class="appendix-meta">
        <tr><td>Nomor: {{ $bast->number }}</td><td class="appendix-right">Tanggal: {{ $bast->occurred_at->format('d-m-Y') }}</td></tr>
        <tr><td>Unit kerja pemilik: {{ $bast->snapshot['opd']['name'] ?? '—' }}</td><td class="appendix-right">Total: {{ count($items) }} item aset</td></tr>
        <tr><td colspan="2">Unit kerja pengguna: {{ $bast->snapshot['holder_opd']['name'] ?? ($bast->snapshot['opd']['name'] ?? '—') }}</td></tr>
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
                        <td class="{{ in_array($loop->index, [0, 4, 6], true) ? 'appendix-center' : '' }}">
                            @foreach ($lines as $line)
                                @if (!$loop->first)<br>@endif{{ $line }}
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="appendix-notes-signatures">
        <div class="appendix-section-title">Catatan pemeriksaan dan tindak lanjut yang disepakati:</div>
        <div class="appendix-note-line"></div><div class="appendix-note-line"></div>
        <table class="appendix-signatures" data-layout="appendix-signatures">
            <tr><td><strong>PIHAK PENYERAH</strong><br>Yang Menyerahkan</td><td><strong>PIHAK PENERIMA</strong><br>Yang Menerima</td></tr>
            <tr><td class="appendix-sign-space"></td><td class="appendix-sign-space"></td></tr>
            <tr><td><strong>{{ $sender['name'] ?? '—' }}</strong><br>NIP. {{ $sender['nip'] ?? '—' }}<br>{{ $sender['position'] ?? '—' }}</td>
                <td><strong>{{ $recipient['name'] ?? '—' }}</strong><br>NIP. {{ $recipient['nip'] ?? '—' }}<br>{{ $recipient['position'] ?? '—' }}</td></tr>
        </table>
    </div>
</section>
