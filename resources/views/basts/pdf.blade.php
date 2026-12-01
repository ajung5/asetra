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
        @page {
            margin: 20mm 18mm 16mm
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            line-height: 1.3;
            color: #111
        }

        .kop {
            border-bottom: 3px solid #111;
            padding-bottom: 7px;
            text-align: center
        }

        .kop table {
            width: 100%
        }

        .gov {
            font-size: 11pt;
            letter-spacing: 1px
        }

        .agency {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase
        }

        .small {
            font-size: 8.5pt
        }

        .title {
            text-align: center;
            font-weight: bold;
            letter-spacing: 1px;
            margin-top: 14px;
            line-height: 1.6
        }

        .number {
            text-align: center;
            margin: 8px 0 14px
        }

        .identity {
            width: 100%;
            margin: 6px 0
        }

        .identity td {
            vertical-align: top
        }

        .key {
            width: 17%
        }

        .colon {
            width: 3%
        }

        .goods {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt
        }

        .goods td {
            vertical-align: top;
            padding: 2px
        }

        .signatures {
            width: 100%;
            text-align: center;
            page-break-inside: avoid;
            margin-top: 12px
        }

        .signatures td {
            width: 33.33%;
            vertical-align: top
        }

        .signatures.two-party td { width: 50%; }
        .signatures.two-party .space { height: 24mm; }
        .space {
            height: 42px
        }

        .responsible {
            text-align: center;
            page-break-inside: avoid;
            margin-top: 12px
        }

        .stamp {
            font-size: 8pt;
            color: #777;
            text-align: center;
            border: 1px solid #bbb;
            padding: 4px;
            margin: 10px 0
        }

        p {
            text-align: justify
        }

        .name {
            font-weight: bold;
            text-decoration: underline
        }

        .footer {
            position: fixed;
            bottom: -7mm;
            font-size: 7pt;
            color: #888;
            left: 0;
            right: 0
        }
    </style>
</head>

<body>
    <div class="kop">
        <table>
            <tr>
                <td style="width:15%"><img src="{{ public_path('images/subang.jpg') }}" style="width:52px"
                        alt="Lambang Subang"></td>
                <td>
                    <div class="gov">{{ config('asetra.government') }}</div>
                    <div class="agency">{{ $s['opd']['name'] }}</div>
                    <div class="small">{{ $s['opd']['address'] }}<br>{{ $s['opd']['phone'] }}</div>
                </td>
            </tr>
        </table>
    </div>
    <div class="title">BERITA ACARA SERAH
        TERIMA<br>{{ $return ? 'PENGEMBALIAN BARANG INVENTARIS' : 'PENYERAHAN BARANG INVENTARIS' }}<br>MILIK PEMERINTAH
        DAERAH KABUPATEN SUBANG<br>PADA {{ mb_strtoupper($s['opd']['name']) }}</div>
    <div class="number">Nomor: {{ $bast->number }}</div>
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
        <tr>
            <td style="width:60%">
                <table class="goods">
                    @foreach (['Kode Barang' => $a['code'], 'ID Barang' => $a['inventory_id'], 'Nama Barang' => $a['name'], 'Merek/Type' => $a['brand'] . ' / ' . $a['model'], 'IMEI' => $a['imei'] ?? '-', 'Serial Number' => $a['serial'] ?? '-', 'Tahun Perolehan' => substr($a['acquired_at'], 0, 4), 'Jumlah' => '1 ' . $a['unit']] as $label => $value)
                        <tr>
                            <td style="width:43%">{{ $loop->iteration }}. {{ $label }}</td>
                            <td style="width:4%">:</td>
                            <td>{{ $value }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td style="width:40%">9. Kelengkapan:<br>{!! nl2br(e($a['accessories'] ?? '-')) !!}<br><br>10. Kondisi: {{ $a['condition'] }}
            </td>
        </tr>
    </table>
    <p>Demikian Berita Acara Serah Terima {{ $return ? 'Pengembalian' : '' }} ini dibuat dalam rangkap 2 (dua) untuk
        dipergunakan sebagaimana mestinya.</p>
    <table class="signatures{{ $two ? ' two-party' : '' }}">
        <tr>
            <td>Yang Menerima,<br><span class="small">{{ $return ? $ownerRole : 'Pengguna Aset' }}</span>
                <div class="space"></div><span class="name">{{ $recipient['name'] }}</span><br>NIP.
                {{ $recipient['nip'] ?: '—' }}
            </td>
            <td>Yang Menyerahkan,<br><span class="small">{{ $return ? 'Pengguna Aset' : $ownerRole }}</span>
                <div class="space"></div><span class="name">{{ $sender['name'] }}</span><br>NIP.
                {{ $sender['nip'] ?: '—' }}
            </td>
            @unless($two)
            <td>Mengetahui/Menyetujui,<br><span class="small">Penanggung Jawab Aset</span>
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
