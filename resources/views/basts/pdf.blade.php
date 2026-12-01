@php
    $s = $bast->snapshot;
    $a = $s['asset'];
    $return = $bast->type === 'return';
    $two = $bast->twoParty();
    $ownerParty = $two ? $s['responsible'] : $s['manager'];
    $ownerRole = $two ? 'Penanggung Jawab Aset' : 'Pengelola Aset';
    $sender = $return ? $s['user'] : $ownerParty;
    $recipient = $return ? $ownerParty : $s['user'];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <style>
        {{-- Arial files are installed locally, never distributed with the application. --}}
        @if(is_readable(storage_path('app/private/asetra-fonts/Arial.ttf')) && is_readable(storage_path('app/private/asetra-fonts/Arial-Bold.ttf')))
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
        @page { size: A4 portrait; margin: 25mm 25mm 17.85mm 25mm; }
        @page :first { margin-top: 10.2mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'AsetraArial', Arial, Helvetica, sans-serif;
            font-size: 12pt;
            line-height: 1.08;
            color: #111;
            margin: 0;
        }
        table { border-collapse: collapse; }
        td { vertical-align: top; overflow-wrap: break-word; }
        .kop { border-bottom: 0; padding: 0; margin: 0 0 12mm; page-break-inside: avoid; page-break-after: avoid; }
        .kop table { width: 100%; table-layout: fixed; }
        .logo-cell { width: 25mm; padding: 0; text-align: center; vertical-align: middle; }
        .logo { width: 22.98mm; height: auto; max-height: 26mm; }
        .letterhead-text { width: 135mm; text-align: center; vertical-align: middle; padding: 0 1mm; }
        .gov { font-size: 16pt; font-weight: normal; line-height: 1.08; }
        .agency { font-size: 18.5pt; font-weight: bold; line-height: 1.08; text-transform: uppercase; }
        .addr { font-size: 12pt; line-height: 1.08; }
        .letterhead-rules { clear: both; padding-top: 1mm; }
        .letterhead-rule-primary { border-top: 2.25pt solid #111; height: 0; font-size: 0; line-height: 0; }
        .letterhead-rule-secondary { border-top: .75pt solid #111; height: 0; margin-top: .45mm; font-size: 0; line-height: 0; }
        .title { font-size: 12pt; font-weight: normal; text-align: center; text-decoration: none; line-height: 1.08; margin: 0; page-break-after: avoid; }
        .number { text-align: center; font-size: 12pt; margin: .5mm 0 6mm; page-break-after: avoid; }
        p { margin: 0 0 2.5mm; text-align: justify; }
        .identity { width: 100%; table-layout: fixed; margin: 0 0 2.5mm; }
        .identity td { font-size: 12pt; line-height: 1.08; padding: .25mm .5mm; }
        .key { width: 30mm; }
        .colon { width: 4.5mm; text-align: center; }
        .goods { width: 100%; table-layout: fixed; font-size: 12pt; margin: 0 0 1mm; }
        .goods td { padding: .15mm .5mm; font-size: 12pt; line-height: 1.08; }
        .goods-key { width: 44mm; }
        .goods-sep { width: 4.5mm; text-align: center; }
        .goods-extra { margin: 0 0 1mm; text-align: left; padding-left: .5mm; }
        .goods-extra-last { margin-bottom: 3mm; }
        .signatures { width: 100%; table-layout: fixed; text-align: center; page-break-inside: avoid; margin-top: 3mm; font-size: 12pt; line-height: 1.08; }
        .signatures td { width: 33.33%; vertical-align: top; padding: 0 1mm; }
        .signatures.two-party td { width: 50%; }
        .signatures.two-party .space { height: 24mm; }
        .space { height: 24mm; }
        .small { font-size: 12pt; }
        .signature-label { height: 12mm; }
        .name { font-weight: bold; text-decoration: underline; }
        .stamp { font-size: 10pt; color: #777; text-align: center; border: 1px solid #bbb; padding: 1mm; margin: 0 0 2.5mm; }
        .footer { position: fixed; bottom: -9mm; font-size: 7pt; color: #777; line-height: 1.1; left: 0; right: 0; }
    </style>
</head>

<body>
    <div class="kop">
        <table>
            <tr>
                <td class="logo-cell"><img src="{{ public_path('images/subang.jpg') }}" class="logo" alt="Lambang Subang"></td>
                <td class="letterhead-text">
                    <div class="gov">{{ config('asetra.government') }}</div>
                    <div class="agency">{{ $s['opd']['name'] }}</div>
                    <div class="addr">{{ $s['opd']['address'] ?? '' }}</div>
                    @if(!empty($s['opd']['phone']))<div class="addr">{{ $s['opd']['phone'] }}</div>@endif
                </td>
            </tr>
        </table>
        <div class="letterhead-rules" aria-hidden="true"><div class="letterhead-rule-primary"></div><div class="letterhead-rule-secondary"></div></div>
    </div>
    <div class="title">BERITA ACARA SERAH
        TERIMA<br>{{ $return ? 'PENGEMBALIAN BARANG INVENTARIS' : 'PENYERAHAN BARANG INVENTARIS' }}<br>MILIK PEMERINTAH
        DAERAH KABUPATEN SUBANG<br>PADA {{ mb_strtoupper($s['opd']['name']) }}</div>
    <div class="number">NOMOR: {{ $bast->number }}</div>
    @if ($bast->status !== 'completed')
        <div class="stamp">{{ $bast->status === 'cancelled' ? 'DIBATALKAN' : ($two ? 'DRAFT — MENUNGGU PERSETUJUAN DUA PIHAK' : 'DRAFT — MENUNGGU PERSETUJUAN TIGA PIHAK') }}
        </div>
    @endif
    <p>
        Pada hari ini {{ App\Services\IndonesianDate::full($bast->occurred_at) }}, kami yang bertanda tangan di bawah
        ini:</p>
    <table class="identity">
        @foreach (['name' => 'Nama', 'nip' => 'NIP', 'position' => 'Jabatan'] as $key => $label)
            <tr>
                <td class="key">{{ $label }}</td>
                <td class="colon">:</td>
                <td>{{ $sender[$key] ?? '—' }}</td>
            </tr>
        @endforeach
    </table>
    <p>{{ $return ? 'Menyerahkan pengembalian' : 'Menyerahkan' }} barang inventaris milik Pemerintah Daerah Kabupaten
        Subang pada {{ $s['opd']['name'] }}, kepada:</p>
    <table class="identity">
        @foreach (['name' => 'Nama', 'nip' => 'NIP', 'position' => 'Jabatan'] as $key => $label)
            <tr>
                <td class="key">{{ $label }}</td>
                <td class="colon">:</td>
                <td>{{ $recipient[$key] ?? '—' }}</td>
            </tr>
        @endforeach
    </table>
    @if (isset($s['holder_opd']) && $s['holder_opd']['id'] != $s['opd']['id'])
        <p>OPD pemilik barang: {{ $s['opd']['name'] }}. OPD pengguna barang: {{ $s['holder_opd']['name'] }}.</p>
    @endif
    <p>
        Dengan identitas barang sebagai berikut:</p>
    <table class="goods">
        @foreach (['Kode Barang' => $a['code'], 'ID Barang' => $a['inventory_id'], 'Nama Barang' => $a['name'], 'Merek/Type' => $a['brand'] . ' / ' . $a['model'], 'IMEI' => $a['imei'] ?? '-', 'Serial Number' => $a['serial'] ?? '-', 'Tahun Perolehan' => substr($a['acquired_at'], 0, 4), 'Jumlah' => '1 ' . $a['unit']] as $label => $value)
            <tr>
                <td class="goods-key">{{ $loop->iteration }}. {{ $label }}</td>
                <td class="goods-sep">:</td>
                <td>{{ $value }}</td>
            </tr>
        @endforeach
    </table>
    <p class="goods-extra">9. Kelengkapan: {!! nl2br(e($a['accessories'] ?? '-')) !!}</p>
    <p class="goods-extra goods-extra-last">10. Kondisi: {{ $a['condition'] }}</p>
    <p>Demikian Berita Acara Serah Terima {{ $return ? 'Pengembalian' : '' }} ini dibuat dalam rangkap 2 (dua) untuk
        dipergunakan sebagaimana mestinya.</p>
    <table class="signatures{{ $two ? ' two-party' : '' }}">
        <tr>
            <td><div class="signature-label">Yang Menerima,<br><span class="small">{{ $return ? $ownerRole : 'Pengguna Aset' }}</span></div>
                <div class="space"></div><span class="name">{{ $recipient['name'] }}</span><br>NIP.
                {{ $recipient['nip'] ?: '—' }}
            </td>
            <td><div class="signature-label">Yang Menyerahkan,<br><span class="small">{{ $return ? 'Pengguna Aset' : $ownerRole }}</span></div>
                <div class="space"></div><span class="name">{{ $sender['name'] }}</span><br>NIP.
                {{ $sender['nip'] ?: '—' }}
            </td>
            @unless($two)
            <td><div class="signature-label">Mengetahui/Menyetujui,<br><span class="small">Penanggung Jawab Aset</span></div>
                <div class="space"></div><span class="name">{{ $s['responsible']['name'] }}</span><br>NIP.
                {{ $s['responsible']['nip'] ?: '—' }}
            </td>
            @endunless
        </tr>
    </table>
    <div class="footer">Asetra v{{ config('asetra.version') }} • Dokumen {{ $bast->uuid }} • Persetujuan akun bukan
        tanda tangan elektronik tersertifikasi.</div>
</body>

</html>
