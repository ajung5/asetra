<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8">
<style>
@page { size: A4 portrait; margin: 21mm 20mm 18mm; }
body { font-family: Arial, Helvetica, sans-serif; color:#111; font-size:11pt; line-height:1.4; margin:0; }
p { margin:0 0 3mm; overflow-wrap:break-word; }
h1,h2,h3,h4,h5,h6 { margin:3mm 0 2mm; page-break-after:avoid; }
h1{font-size:15pt;} h2{font-size:13pt;} h3{font-size:12pt;}
table { width:100%; border-collapse:collapse; table-layout:fixed; margin:2mm 0; font-size:10pt; }
td, th { padding:1.5mm; vertical-align:top; overflow-wrap:break-word; word-wrap:break-word; }
thead { display:table-header-group; } td, th { border:.5pt solid #777; } tr { page-break-inside:avoid; }
.rich-asset-table th { background:#eee; font-weight:bold; } .rich-asset-table td:first-child,.rich-asset-table th:first-child { width:5%; }
table.asetra-signature td { border:0; }
img { max-width:100%; max-height:150mm; }
.asetra-page-break { page-break-before:always; height:0; visibility:hidden; font-size:0; line-height:0; margin:0; }
.rich-footer { position:fixed; bottom:-11mm; left:0; right:0; font-size:7pt; color:#777; }
.rich-stamp { margin-bottom:3mm; text-align:center; font-size:9pt; color:#666; border:.5pt solid #aaa; }
</style></head>
<body>
@if ($bast->status !== 'completed' || ($bast->snapshot['preview'] ?? false))
<div class="rich-stamp">{{ ($bast->snapshot['preview'] ?? false) ? 'PREVIEW — BUKAN DOKUMEN RESMI' : ($bast->status === 'cancelled' ? 'DIBATALKAN' : 'DRAFT — MENUNGGU PERSETUJUAN') }}</div>
@endif
{{-- Sanitized and text-node rendered by BastRichPreset, not raw request HTML. --}}
{!! $html !!}
<div class="rich-footer">Asetra v{{ config('asetra.version') }} • Dokumen {{ $bast->uuid }}</div>
</body></html>
