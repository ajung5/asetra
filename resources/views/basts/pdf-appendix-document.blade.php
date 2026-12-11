<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @if (is_readable(storage_path('app/private/asetra-fonts/Arial.ttf')) && is_readable(storage_path('app/private/asetra-fonts/Arial-Bold.ttf')))
        @font-face { font-family: AsetraArial; src: url("file://{{ storage_path('app/private/asetra-fonts/Arial.ttf') }}") format('truetype'); font-weight: 400; }
        @font-face { font-family: AsetraArial; src: url("file://{{ storage_path('app/private/asetra-fonts/Arial-Bold.ttf') }}") format('truetype'); font-weight: 700; }
    @endif
    @page { size: A4 landscape; margin: 14.5mm 17mm 14mm 17mm; }
    * { box-sizing: border-box; }
    body { font-family: AsetraArial, Arial, Helvetica, sans-serif; color: #111; font-size: 10pt; line-height: 12pt; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    .appendix-title { text-align: center; font-size: 11.5pt; line-height: 14pt; font-weight: bold; margin: 0 0 2mm; }
    .appendix-meta { font-size: 10pt; table-layout: fixed; margin: 0 0 2mm; }
    .appendix-meta td { padding: .3mm 0; vertical-align: middle; overflow-wrap: break-word; }
    .appendix-right { text-align: right; }
    .appendix-stamp { color: #666; text-align: center; border: .5pt solid #aaa; font-size: 9pt; margin-bottom: 2mm; }
    .appendix-section-title { font-weight: bold; font-size: 10.5pt; margin: 0 0 1.2mm; page-break-after: avoid; }
    .appendix-table { font-size: 9.5pt; line-height: 11pt; table-layout: fixed; }
    .appendix-table thead { display: table-header-group; }
    .appendix-table th, .appendix-table td { border: .5pt solid #333; padding: 1.5mm; vertical-align: middle; overflow-wrap: break-word; word-wrap: break-word; }
    .appendix-table th { text-align: center; vertical-align: middle; font-weight: bold; background: #ededed; }
    .appendix-center { text-align: center; }
    .appendix-asset-name { font-size: 10pt; font-weight: bold; }
    .appendix-table tr { page-break-inside: avoid; }
    .appendix-notes-signatures { page-break-inside: avoid; margin-top: 1mm; }
    .appendix-note-text { white-space: pre-wrap; overflow-wrap: break-word; word-wrap: break-word; margin: 1mm 0 3mm; }
    .appendix-note-line { height: 5mm; border-bottom: .5pt dotted #555; }
    .appendix-signatures { margin-top: 3mm; table-layout: fixed; text-align: center; }
    .appendix-signatures td { width: 50%; padding: .5mm; vertical-align: top; overflow-wrap: break-word; }
    .appendix-sign-space { height: 15mm; }
    .appendix-footer { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 7pt; line-height: 8pt; color: #777; }
</style>
</head>
<body>
    @include('basts.pdf-appendix', ['items' => $items, 'bast' => $bast])
    <div class="appendix-footer">Asetra v{{ config('asetra.version') }} • Dokumen {{ $bast->uuid }}</div>
</body>
</html>
