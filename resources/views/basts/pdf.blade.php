@php
    $s = $bast->snapshot;
    $a = $s['asset'];
    $return = $bast->type === 'return';
    $two = $bast->twoParty();
    $ownerParty = $two ? $s['responsible'] : $s['manager'];
    $sender = $return ? $s['user'] : $ownerParty;
    $recipient = $return ? $ownerParty : $s['user'];
    $items = $bast->assetsSnapshot();
    $multi = count($items) > 1;
    $preset = $s['draft_preset']['content'] ?? null;
    $renderPreset = fn($field) => App\Services\BastPresetText::render($preset[$field] ?? '', $bast);
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <style>
        {{-- Arial files are installed locally, never distributed with the application. --}} @if (is_readable(storage_path('app/private/asetra-fonts/Arial.ttf')) &&
                is_readable(storage_path('app/private/asetra-fonts/Arial-Bold.ttf')))
            @font-face {
                font-family: 'AsetraArial';
                src: url("file://{{ storage_path('app/private/asetra-fonts/Arial.ttf') }}") format('truetype');
                font-weight: 400;
                font-style: normal;
            }

            @font-face {
                font-family: 'AsetraArial';
                src: url("file://{{ storage_path('app/private/asetra-fonts/Arial-Bold.ttf') }}") format('truetype');
                font-weight: 700;
                font-style: normal;
            }
        @endif
        /* DOCX: page margins 1418/1418/1012/1418 twips; floating kop offset -840 twips.
           First page starts at the kop; continuation pages use normal top margin. */
        @page {
            size: A4 portrait;
            margin: 25mm 25mm 17.85mm 25mm;
        }

        @page :first {
            margin-top: 10.2mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'AsetraArial', Arial, Helvetica, sans-serif;
            font-size: 12pt;
            line-height: 12.96pt;
            color: #111;
            margin: 0;
        }

        table {
            border-collapse: collapse;
        }

        td {
            vertical-align: top;
            overflow-wrap: break-word;
        }

        /* The letterhead is in normal flow, independent of the old table sizing. */
        .kop {
            padding: 0;
            margin: 0 0 7.5mm;
            page-break-inside: avoid;
        }

        .kop-header {
            position: relative;
            min-height: 26mm;
        }

        .logo {
            position: absolute;
            top: 0;
            left: 1mm;
            width: 22.98mm;
            height: 26mm;
        }

        .letterhead-text {
            margin-left: 25mm;
            width: 135mm;
            padding: 0;
            text-align: center;
        }

        .gov {
            font-size: 16pt;
            font-weight: normal;
            line-height: 18pt;
        }

        .agency {
            font-size: 18.5pt;
            font-weight: bold;
            line-height: 21pt;
            text-transform: uppercase;
        }

        .addr {
            font-size: 12pt;
            line-height: 12.96pt;
        }

        .letterhead-rules {
            clear: both;
            padding-top: 1mm;
        }

        .letterhead-rule-primary {
            border-top: 2.25pt solid #111;
            height: 0;
            font-size: 0;
            line-height: 0;
        }

        .letterhead-rule-secondary {
            border-top: .75pt solid #111;
            height: 0;
            margin-top: .45mm;
            font-size: 0;
            line-height: 0;
        }

        .title {
            font-size: 12pt;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
            line-height: 12.96pt;
            margin: 0;
            page-break-after: avoid;
        }

        .number {
            text-align: center;
            font-size: 12pt;
            line-height: 12.96pt;
            margin: 0 0 2mm;
            page-break-after: avoid;
        }

        /* Dompdf's native font metrics scale the CSS line-height by about 1.15
           (18pt CSS rendered as 20.7pt in QA). Compensate to target 18pt
           effective leading (1.5 x 12pt), without reducing the font size. */
        p {
            margin: 0 0 6pt;
            text-indent: 0;
            text-align: justify;
            line-height: 15.65pt;
        }

        /* No table sizing or hidden guide rows for the sixteen data rows.
           Values remain normal-flow blocks; labels/colons occupy only their own
           reserved columns. A multiline value grows its row, never overlays the next. */
        .identity,
        .goods {
            width: 160mm;
            margin: 0 0 .8mm;
            font-size: 12pt;
            line-height: 12.96pt;
        }

        /* One blank paragraph line after each party's compact identity block. */
        .identity {
            margin-bottom: 18pt;
        }

        .field-row {
            position: relative;
            min-height: 12.96pt;
            margin: 0;
            padding: 0;
            page-break-inside: avoid;
        }

        .field-label,
        .goods-key,
        .field-sep {
            position: absolute;
            top: 0;
            margin: 0;
            padding: 0;
            line-height: 12.96pt;
            white-space: nowrap;
        }

        .field-label {
            left: 0;
        }

        .field-sep {
            width: 4.5mm;
            text-align: center;
        }

        .identity .field-label {
            width: 30mm;
        }

        .identity .field-sep {
            left: 30mm;
        }

        .identity .field-value {
            margin-left: 34.5mm;
            width: 125.5mm;
        }

        .goods-key {
            left: 0;
            width: 44mm;
        }

        .goods .field-sep {
            left: 44mm;
        }

        .goods {
            margin-left: 12.7mm;
            width: 147.3mm;
        }

        .goods .field-value {
            margin-left: 48.5mm;
            width: 98.8mm;
        }

        /* Checklist: a small unmarked box for manual physical verification, not an approval. */
        .goods-accessories {
            page-break-inside: auto;
        }

        /* Equal-width columns only within the value field. No flex/grid in Dompdf.
           Each pair is one table row; a wrapped value increases the whole row height. */
        .accessory-columns {
            width: 98.8mm;
            table-layout: fixed;
            border-collapse: collapse;
            border-spacing: 0;
            margin: 0;
            padding: 0;
            page-break-inside: auto;
        }

        .accessory-columns tr {
            page-break-inside: avoid;
        }

        .accessory-columns td {
            width: 49.4mm;
            padding: 0;
            border: 0;
            vertical-align: top;
            line-height: 12.96pt;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        .accessory-columns .accessory-item {
            padding-right: 1.5mm;
        }

        .accessory-item {
            position: relative;
            padding: 0 0 0 4.5mm;
            margin: 0;
            min-height: 12.96pt;
            line-height: 12.96pt;
            page-break-inside: avoid;
        }

        .accessory-box {
            display: block;
            position: absolute;
            left: 0;
            top: 1mm;
            width: 2.6mm;
            height: 2.6mm;
            border: .6pt solid #111;
            font-size: 0;
            line-height: 0;
        }

        .field-value {
            padding: 0;
            min-height: 12.96pt;
            line-height: 12.96pt;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        /* Handover only: additional loan terms begin on a fresh page.
           Preserve font, page margins and the handwritten signature space. */
        .loan-terms {
            page-break-before: always;
        }

        .preset-terms p {
            overflow-wrap: break-word;
        }

        .asset-appendix {
            page-break-before: always;
        }

        .appendix-title {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            margin: 0 0 2mm;
        }

        .appendix-meta {
            font-size: 10pt;
            line-height: 13pt;
            text-align: center;
            margin-bottom: 4mm;
        }

        .appendix-table {
            width: 160mm;
            table-layout: auto;
            font-size: 10pt;
            line-height: 13pt;
        }

        .appendix-table thead {
            display: table-header-group;
        }

        .appendix-table th, .appendix-table td {
            border: .5pt solid #444;
            padding: 2mm;
            vertical-align: top;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        .appendix-table th {
            background: #eee;
            text-align: left;
        }

        .appendix-table .appendix-no {
            width: 7mm;
            text-align: center;
        }

        .appendix-table .appendix-detail {
            width: 70.5mm;
        }

        .appendix-table tr {
            page-break-inside: avoid;
        }

        .loan-terms-heading {
            page-break-after: avoid;
        }

        .loan-clause {
            margin-left: 12.7mm;
            padding-left: 6mm;
            text-indent: -6mm;
            page-break-inside: avoid;
        }

        .loan-subclause {
            margin-left: 18.7mm;
            padding-left: 6mm;
            text-indent: -6mm;
            page-break-inside: avoid;
        }

        .loan-prohibition {
            page-break-after: avoid;
        }

        .loan-closing {
            page-break-after: avoid;
        }

        /* Keep the handwritten signature block together; retain 24mm of clear space.
           Only the equal-width signature columns still use a table. */
        .signature-block {
            page-break-inside: avoid;
            margin-top: 1mm;
        }

        .signatures {
            width: 160mm;
            table-layout: auto;
            text-align: center;
            page-break-inside: avoid;
            font-size: 12pt;
            line-height: 12.96pt;
        }

        .signatures td {
            width: 33.33%;
            vertical-align: top;
            padding: 0;
            line-height: 12.96pt;
        }

        .signatures.two-party td {
            width: 50%;
        }

        .signatures .space {
            height: 24mm;
            font-size: 0;
            line-height: 0;
            padding: 0;
        }

        .name {
            font-weight: bold;
            text-decoration: underline;
        }

        .stamp {
            font-size: 10pt;
            color: #777;
            text-align: center;
            border: 1px solid #bbb;
            padding: .5mm;
            margin: 0 0 1mm;
        }

        .footer {
            position: fixed;
            bottom: -9mm;
            font-size: 7pt;
            color: #777;
            line-height: 8pt;
            left: 0;
            right: 0;
        }
    </style>
</head>

<body>
    <div class="kop" data-layout="kop">
        <div class="kop-header">
            <img src="{{ public_path('images/subang.png') }}" class="logo" data-layout="logo" alt="Lambang Subang">
            <div class="letterhead-text" data-layout="kop-text">
                <div class="gov" data-layout="gov">{{ config('asetra.government') }}</div>
                <div class="agency" data-layout="agency">{{ $s['opd']['name'] }}</div>
                <div class="addr">{{ $s['opd']['address'] ?? '' }}</div>
                @if (!empty($s['opd']['phone']))
                    <div class="addr">{{ $s['opd']['phone'] }}</div>
                @endif
            </div>
        </div>
        <div class="letterhead-rules" aria-hidden="true">
            <div class="letterhead-rule-primary"></div>
            <div class="letterhead-rule-secondary"></div>
        </div>
    </div>
    @if ($preset)
        <div class="title" data-layout="title">{!! nl2br(e(mb_strtoupper($renderPreset('title')))) !!}</div>
    @else
    <div class="title" data-layout="title">BERITA ACARA SERAH
        TERIMA<br>{{ $return ? 'PENGEMBALIAN BARANG INVENTARIS' : 'PENYERAHAN BARANG INVENTARIS' }}<br>MILIK PEMERINTAH
        DAERAH KABUPATEN SUBANG<br>PADA {{ mb_strtoupper($s['opd']['name']) }}</div>
    @endif
    <div class="number">NOMOR: {{ $bast->number }}</div>
    @if ($bast->status !== 'completed')
        <div class="stamp">
            {{ ($s['preview'] ?? false) ? 'PREVIEW — BUKAN DOKUMEN RESMI' : ($bast->status === 'cancelled' ? 'DIBATALKAN' : ($bast->managerOnlyApproval() ? 'DRAFT — MENUNGGU PERSETUJUAN PENGELOLA' : ($two ? 'DRAFT — MENUNGGU PERSETUJUAN DUA PIHAK' : 'DRAFT — MENUNGGU PERSETUJUAN TIGA PIHAK'))) }}
        </div>
    @endif
    @if ($preset)
        <p>{!! nl2br(e($renderPreset('opening'))) !!}</p>
    @else
    <p>
        Pada hari ini {{ App\Services\IndonesianDate::full($bast->occurred_at) }}, kami yang bertanda tangan di bawah
        ini:</p>
    @endif
    <div class="identity">
        @foreach (['name' => 'Nama', 'nip' => 'NIP', 'position' => 'Jabatan'] as $key => $label)
            <div class="field-row" data-layout="sender-row-{{ $key }}">
                <div class="field-label key">{{ $label }}</div>
                <div class="field-sep colon">:</div>
                <div class="field-value" data-layout="sender-{{ $key }}">{{ $sender[$key] ?? '—' }}</div>
            </div>
        @endforeach
    </div>
    @if ($preset)
        <p data-layout="after-sender">{!! nl2br(e($renderPreset('transfer'))) !!}</p>
    @else
    <p data-layout="after-sender">{{ $return ? 'Menyerahkan pengembalian' : 'Menyerahkan' }} barang inventaris milik Pemerintah Daerah Kabupaten
        Subang pada {{ $s['opd']['name'] }}, kepada:</p>
    @endif
    <div class="identity">
        @foreach (['name' => 'Nama', 'nip' => 'NIP', 'position' => 'Jabatan'] as $key => $label)
            <div class="field-row" data-layout="recipient-row-{{ $key }}">
                <div class="field-label key">{{ $label }}</div>
                <div class="field-sep colon">:</div>
                <div class="field-value" data-layout="recipient-{{ $key }}">{{ $recipient[$key] ?? '—' }}
                </div>
            </div>
        @endforeach
    </div>
    @if ($multi)
        <p data-layout="after-recipient">Daftar {{ count($items) }} item barang inventaris tercantum dalam lampiran yang merupakan bagian tidak terpisahkan dari berita acara ini.</p>
    @else
    <p data-layout="after-recipient">
        Dengan identitas barang sebagai berikut:</p>
    @php
    // Presentation only: preserve the stored snapshot, including comma decimal numbers.
    $accessories = array_values(
        array_filter(
            array_map(
                'trim',
                preg_split('/\R+|;|(?<!\d),|,(?!\d)/u', (string) ($a['accessories'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?:
                [],
            ),
            static fn($item) => $item !== '' && $item !== '-' && $item !== '—',
        ),
    );
    @endphp
    <div class="goods">
        @foreach (['Kode Barang' => $a['code'], 'ID Barang' => $a['inventory_id'], 'Nama Barang' => $a['name'], 'Merek/Type' => $a['brand'] . ' / ' . ($a['model'] ?? ''), 'IMEI' => $a['imei'] ?? '-', 'Serial Number' => $a['serial'] ?? '-', 'Tahun Perolehan' => substr($a['acquired_at'], 0, 4), 'Jumlah' => '1 ' . $a['unit'], 'Kelengkapan' => $a['accessories'] ?? '-', 'Kondisi' => $a['condition']] as $label => $value)
            <div class="field-row{{ $label === 'Kelengkapan' ? ' goods-accessories' : '' }}"
                data-layout="goods-row-{{ $loop->iteration }}">
                <div class="goods-key" data-layout="goods-label-{{ $loop->iteration }}">{{ $loop->iteration }}.
                    {{ $label }}</div>
                <div class="field-sep goods-sep">:</div>
                @if ($label === 'Kelengkapan')
                    <div class="field-value" data-layout="goods-{{ $loop->iteration }}">
                        @if (count($accessories) > 1)
                            <table class="accessory-columns">
                                <tbody>
                                    @foreach (array_chunk($accessories, 2) as $pairIndex => $pair)
                                        <tr>
                                            @foreach ($pair as $column => $item)
                                                <td>
                                                    <div class="accessory-item"
                                                        data-layout="accessory-item-{{ $pairIndex * 2 + $column + 1 }}">
                                                        <span class="accessory-box"
                                                            aria-hidden="true">&nbsp;</span>{{ $item }}
                                                    </div>
                                                </td>
                                            @endforeach
                                            @if (count($pair) === 1)
                                                <td aria-hidden="true">&nbsp;</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @elseif(count($accessories) === 1)
                            <div class="accessory-item" data-layout="accessory-item-1"><span class="accessory-box"
                                    aria-hidden="true">&nbsp;</span>{{ $accessories[0] }}</div>
                            @else{{ '-' }}
                        @endif
                    </div>
                @else
                    <div class="field-value" data-layout="goods-{{ $loop->iteration }}">{!! nl2br(e($value)) !!}</div>
                @endif
            </div>
        @endforeach
    </div>
    @endif
    @if ($preset)
        @if (filled($preset['terms'] ?? ''))
            <div class="preset-terms">
                <p class="loan-terms-heading">Dengan ketentuan sebagai berikut:</p>
                @foreach (preg_split('/\R/u', $renderPreset('terms'), -1, PREG_SPLIT_NO_EMPTY) as $clause)
                    @php
                        $line = trim($clause);
                        $class = match (true) {
                            preg_match('/^(?:\d+(?:\.\d+)+[.)]?|\(?[a-z]\))[\s]+/u', $line) === 1 => 'loan-subclause',
                            preg_match('/^[a-z]\.\s+/u', $line) === 1 => 'loan-subclause',
                            preg_match('/^(?:\(?\d+[.)]|[IVXLCDM]+[.)]|[-•–])\s+/u', $line) === 1 => 'loan-clause',
                            default => '',
                        };
                    @endphp
                    <p @class([$class])>{{ $line }}</p>
                @endforeach
            </div>
        @endif
    @elseif (!$return)
        <div class="loan-terms">
            <p class="loan-terms-heading" data-layout="loan-terms-heading">Dengan ketentuan sebagai berikut :</p>
            <p class="loan-clause" data-layout="loan-clause-1">1. Barang Inventaris yang dipinjamkan tersebut merupakan
                Barang Milik Daerah Pemerintah Kabupaten Subang yang dipergunakan untuk menunjang pelaksanaan tugas,
                fungsi, dan kegiatan operasional kedinasan sesuai dengan peruntukannya.</p>
            <p class="loan-clause" data-layout="loan-clause-2">2. Sejak Berita Acara Serah Terima Peminjaman ini
                ditandatangani, segala bentuk pengamanan, pengurusan dan pemeliharaan kehilangan atas Barang
                Inventaris/BMD yang menjadi objek peminjaman tersebut diatas sepenuhnya menjadi tanggung jawab Peminjam.
            </p>
            <p class="loan-clause loan-prohibition" data-layout="loan-clause-3">3. Barang Inventaris tersebut
                <strong>tidak diperbolehkan</strong>:
            </p>
            <p class="loan-subclause" data-layout="loan-clause-a">a. Dipindahtangankan atau dipinjamkan kepada pihak
                lain dalam bentuk apapun;</p>
            <p class="loan-subclause" data-layout="loan-clause-b">b. Diubah atau dimodifikasi pengaturannya, termasuk
                konfigurasi perangkat, reset, atau pemasangan perangkat lunak/pengaturan lain tanpa persetujuan Pengurus
                Barang;</p>
            <p class="loan-subclause" data-layout="loan-clause-c">c. Dibuka, dilepas, atau dirusak stempel, label, atau
                tanda inventaris yang melekat pada perangkat (termasuk segel pengamanan);</p>
            <p class="loan-subclause" data-layout="loan-clause-d">d. Digunakan untuk kepentingan di luar tugas
                kedinasan;</p>
            <p class="loan-subclause" data-layout="loan-clause-e">e. Apabila Peminjam alih tugas, mutasi, atau pensiun,
                maka Barang Inventaris dimaksud wajib diserahkan kembali kepada Dinas Komunikasi dan Informatika melalui
                petugas Pengurus Barang.</p>
            <p data-layout="loan-clause-tgr">Apabila terjadi kehilangan atas Barang Inventaris/BMD tersebut diatas
                sepenuhnya menjadi kewajiban dan tanggung jawab Peminjam untuk diproses melalui Tuntutan Ganti Rugi
                (TGR) sesuai dengan peraturan perundang-undangan yang berlaku.</p>
        </div>
    @endif
    @if ($preset)
        <p data-layout="closing">{!! nl2br(e($renderPreset('closing'))) !!}</p>
    @else
    <p class="{{ $return ? '' : 'loan-closing' }}" data-layout="closing">Demikian Berita Acara Serah Terima
        {{ $return ? 'Pengembalian' : '' }} ini dibuat dalam rangkap 2 (dua) untuk
        dipergunakan sebagaimana mestinya.</p>
    @endif
    <div class="signature-block" data-layout="signatures">
        <table class="signatures{{ $two ? ' two-party' : '' }}">
            <tr>
                <td>Yang Menerima,</td>
                <td>Yang Menyerahkan,</td>
                @unless ($two)
                    <td>Mengetahui/Menyetujui,</td>
                @endunless
            </tr>
            <tr>
                <td class="space" data-layout="signature-space">&nbsp;</td>
                <td class="space">&nbsp;</td>
                @unless ($two)
                    <td class="space">&nbsp;</td>
                @endunless
            </tr>
            <tr>
                <td><span class="name">{{ $recipient['name'] }}</span><br>NIP. {{ $recipient['nip'] ?: '—' }}</td>
                <td><span class="name">{{ $sender['name'] }}</span><br>NIP. {{ $sender['nip'] ?: '—' }}</td>
                @unless ($two)
                    <td><span class="name">{{ $s['responsible']['name'] }}</span><br>NIP.
                        {{ $s['responsible']['nip'] ?: '—' }}</td>
                @endunless
            </tr>
        </table>
    </div>
    @if ($multi && !($omitAppendix ?? false))
        @include('basts.pdf-appendix', ['items' => $items, 'bast' => $bast])
    @endif
    <div class="footer">Asetra v{{ config('asetra.version') }} • Dokumen {{ $bast->uuid }}</div>
</body>

</html>
