<section class="asset-appendix" data-layout="asset-appendix">
    <div class="appendix-title">LAMPIRAN DAFTAR ASET<br>{{ $bast->type === 'return' ? 'BERITA ACARA PENGEMBALIAN (BAP)' : 'BERITA ACARA SERAH TERIMA (BAST)' }}</div>
    <div class="appendix-meta">
        Nomor: {{ $bast->number }} · Tanggal: {{ $bast->occurred_at->format('d-m-Y') }}<br>
        Unit Kerja pemilik: {{ $bast->snapshot['opd']['name'] ?? '—' }}<br>
        Unit Kerja pengguna: {{ $bast->snapshot['holder_opd']['name'] ?? ($bast->snapshot['opd']['name'] ?? '—') }}<br>
        Total: {{ count($items) }} item aset
        @if ($bast->status !== 'completed')<br>{{ ($bast->snapshot['preview'] ?? false) ? 'PREVIEW — BUKAN DOKUMEN RESMI' : ($bast->status === 'cancelled' ? 'DIBATALKAN' : 'DRAFT — MENUNGGU PERSETUJUAN') }}@endif
    </div>
    <table class="appendix-table">
        <thead><tr>
            <th class="appendix-no">No.</th>
            <th class="appendix-detail">Identitas barang</th>
            <th class="appendix-detail">Rincian barang</th>
        </tr></thead>
        <tbody>
            @foreach ($items as $item)
                <tr data-layout="appendix-asset">
                    <td class="appendix-no">{{ $loop->iteration }}</td>
                    <td class="appendix-detail">
                        <strong>{{ $item['name'] ?? '—' }}</strong><br>
                        ID barang: {{ $item['inventory_id'] ?? '—' }}<br>
                        Kode barang: {{ $item['code'] ?? '—' }}<br>
                        Merek/Type: {{ $item['brand'] ?? '—' }} / {{ $item['model'] ?? '—' }}<br>
                        Tahun perolehan: {{ filled($item['acquired_at'] ?? null) ? \Illuminate\Support\Carbon::parse($item['acquired_at'])->setTimezone(config('app.timezone'))->format('Y') : '—' }}
                    </td>
                    <td class="appendix-detail">
                        Serial Number: {{ $item['serial'] ?? '—' }}<br>
                        IMEI: {{ $item['imei'] ?? '—' }}<br>
                        Jumlah: 1 {{ $item['unit'] ?? 'unit' }}<br>
                        Kondisi: {{ $item['condition'] ?? '—' }}<br>
                        Kelengkapan: {{ preg_replace('/\s+/u', ' ', $item['accessories'] ?? '—') ?: '—' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
