<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Stiker aset 50 × 30 mm</title>
    <style>
        @page {
            size: A4;
            margin: 10mm
        }

        body {
            font-family: Arial, sans-serif
        }

        .sheet {
            display: grid;
            grid-template-columns: repeat(3, 50mm);
            gap: 4mm
        }

        .label {
            width: 50mm;
            height: 30mm;
            box-sizing: border-box;
            border: .2mm solid black;
            padding: 2mm;
            break-inside: avoid;
            overflow: hidden
        }

        .head {
            font-size: 6pt;
            font-weight: bold;
            height: 5mm;
            border-bottom: .2mm solid black
        }

        .row {
            display: flex;
            align-items: center;
            font-size: 5.5pt;
            height: 19mm
        }

        .row img {
            width: 19mm;
            height: 19mm
        }

        .info {
            flex: 1;
            overflow-wrap: anywhere
        }

        .id {
            font-size: 6pt;
            font-weight: bold
        }

        button {
            padding: 10px;
            margin: 15px
        }

        @media print {
            .help {
                display: none
            }

            body {
                margin: 0
            }
        }
    </style>
</head>

<body>
    <div class="help">Ukuran 5 × 3 cm. Cetak skala 100%, nonaktifkan header/footer. <button
            onclick="window.print()">Cetak / Simpan PDF</button></div>
    <div class="sheet">
        @foreach ($assets as $a)
            <div class="label">
                <div class="head">PEMERINTAH KABUPATEN SUBANG<br>{{ $a->opd->name }}</div>
                <div class="row"><img alt="QR"
                        src="data:image/svg+xml;base64,{{ base64_encode(App\Services\Qr::svg(route('track', $a->uuid))) }}">
                    <div class="info">
                        <div class="id">{{ $a->inventory_id }}</div>
                        {{ $a->name }}<br>{{ $a->acquired_at->year }} · {{ $a->brand }}<br>SN:
                        {{ $a->serial }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</body>

</html>
