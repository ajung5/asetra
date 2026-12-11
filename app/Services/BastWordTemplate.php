<?php

namespace App\Services;

use App\Models\Bast;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use ZipArchive;

final class BastWordTemplate
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public const ASSET_TOKENS = [
        '{id_aset}' => 'inventory_id', '{kode_aset}' => 'code', '{nama_aset}' => 'name',
        '{merek}' => 'brand', '{tipe}' => 'model', '{serial_number}' => 'serial',
        '{imei}' => 'imei', '{kondisi}' => 'condition', '{kelengkapan}' => 'accessories',
        '{satuan}' => 'unit',
    ];

    public const PARTY_TOKENS = ['{jenis_dokumen}', '{nip_penyerah}', '{jabatan_penyerah}', '{nip_penerima}', '{jabatan_penerima}', '{tahun_perolehan}', '{daftar_aset}'];

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['draft_pdf' => $message]);
    }

    private function xml(string $bytes): DOMDocument
    {
        $doc = new DOMDocument;
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $bytes) || ! @$doc->loadXML($bytes, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            $this->fail('Struktur Word tidak valid atau mengandung XML yang tidak diizinkan.');
        }

        if ($doc->doctype !== null) {
            $this->fail('DOCTYPE tidak diizinkan di file Word.');
        }

        return $doc;
    }

    private function values(Bast $bast): array
    {
        $values = [];
        foreach (BastPresetText::TOKENS as $token) {
            $values[$token] = BastPresetText::render($token, $bast);
        }
        $s = $bast->snapshot;
        $sender = $bast->type === 'return' ? $s['user'] : $s['responsible'];
        $receiver = $bast->type === 'return' ? $s['responsible'] : $s['user'];
        $values += [
            '{jenis_dokumen}' => $bast->type === 'return' ? 'BERITA ACARA PENGEMBALIAN (BAP)' : 'BERITA ACARA SERAH TERIMA (BAST)',
            '{nip_penyerah}' => $sender['nip'] ?? '—', '{jabatan_penyerah}' => $sender['position'] ?? '—',
            '{nip_penerima}' => $receiver['nip'] ?? '—', '{jabatan_penerima}' => $receiver['position'] ?? '—',
        ];
        if (count($bast->assetsSnapshot()) === 1) {
            $asset = $bast->assetsSnapshot()[0];
            foreach (self::ASSET_TOKENS as $token => $key) {
                $values[$token] = (string) ($asset[$key] ?? '—');
            }
            $values['{tahun_perolehan}'] = $this->year($asset);
        }

        return $values;
    }

    private function year(array $asset): string
    {
        return ! empty($asset['acquired_at']) ? Carbon::parse($asset['acquired_at'])->setTimezone(config('app.timezone'))->format('Y') : '—';
    }

    private function element(DOMDocument $doc, string $name, ?string $value = null): DOMElement
    {
        $element = $doc->createElementNS(self::W, 'w:'.$name);
        if ($value !== null) {
            $element->appendChild($doc->createTextNode($value));
        }

        return $element;
    }

    private function paragraph(DOMDocument $doc, string $text): DOMElement
    {
        $p = $this->element($doc, 'p');
        $run = $p->appendChild($this->element($doc, 'r'));
        $run->appendChild($this->element($doc, 't', $text));

        return $p;
    }

    private function table(DOMDocument $doc, array $items): DOMElement
    {
        $table = $this->element($doc, 'tbl');
        $properties = $table->appendChild($this->element($doc, 'tblPr'));
        $tableWidth = $properties->appendChild($this->element($doc, 'tblW'));
        $tableWidth->setAttributeNS(self::W, 'w:type', 'pct');
        $tableWidth->setAttributeNS(self::W, 'w:w', '5000');
        $borders = $properties->appendChild($this->element($doc, 'tblBorders'));
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $border) {
            $edge = $borders->appendChild($this->element($doc, $border));
            $edge->setAttributeNS(self::W, 'w:val', 'single');
            $edge->setAttributeNS(self::W, 'w:sz', '4');
            $edge->setAttributeNS(self::W, 'w:color', '808080');
        }
        $grid = $table->appendChild($this->element($doc, 'tblGrid'));
        foreach ([500, 4000, 4000] as $columnWidth) {
            $column = $grid->appendChild($this->element($doc, 'gridCol'));
            $column->setAttributeNS(self::W, 'w:w', (string) $columnWidth);
        }
        $rows = [[['No.'], ['Identitas aset'], ['Rincian aset']]];
        foreach ($items as $i => $asset) {
            $rows[] = [
                [(string) ($i + 1)],
                [$asset['name'] ?? '—', 'ID: '.($asset['inventory_id'] ?? '—'), 'Kode: '.($asset['code'] ?? '—'), 'Merek/tipe: '.($asset['brand'] ?? '—').' / '.($asset['model'] ?? '—'), 'Tahun: '.$this->year($asset)],
                ['SN: '.($asset['serial'] ?? '—'), 'IMEI: '.($asset['imei'] ?? '—'), 'Jumlah: 1 '.($asset['unit'] ?? 'unit'), 'Kondisi: '.($asset['condition'] ?? '—'), 'Kelengkapan: '.($asset['accessories'] ?? '—')],
            ];
        }
        foreach ($rows as $i => $row) {
            $tr = $table->appendChild($this->element($doc, 'tr'));
            $trPr = $tr->appendChild($this->element($doc, 'trPr'));
            if ($i === 0) {
                $trPr->appendChild($this->element($doc, 'tblHeader'));
            }
            $trPr->appendChild($this->element($doc, 'cantSplit'));
            foreach ($row as $column => $lines) {
                $cell = $tr->appendChild($this->element($doc, 'tc'));
                $tcPr = $cell->appendChild($this->element($doc, 'tcPr'));
                $width = $tcPr->appendChild($this->element($doc, 'tcW'));
                $width->setAttributeNS(self::W, 'w:type', 'dxa');
                $width->setAttributeNS(self::W, 'w:w', $column === 0 ? '500' : '4000');
                foreach ($lines as $line) {
                    $cell->appendChild($this->paragraph($doc, preg_replace('/\s+/u', ' ', (string) $line) ?? '—'));
                }
            }
        }

        return $table;
    }

    private function replaceList(DOMDocument $doc, DOMElement $p, Bast $bast, bool $main): void
    {
        if (! $main || $p->parentNode?->localName !== 'body') {
            $this->fail('Letakkan {daftar_aset} pada paragraf tersendiri di badan dokumen Word, bukan di tabel atau header.');
        }
        if (count($bast->assetsSnapshot()) > 1) {
            for ($next = $p->nextSibling; $next; $next = $next->nextSibling) {
                if ($next instanceof DOMElement && $next->localName !== 'sectPr' && ($next->localName !== 'p' || trim($next->textContent) !== '')) {
                    $this->fail('Untuk multi-aset, letakkan {daftar_aset} di paragraf terakhir setelah tanda tangan.');
                }
            }
            $heading = $this->paragraph($doc, 'LAMPIRAN DAFTAR ASET');
            $properties = $this->element($doc, 'pPr');
            $properties->appendChild($this->element($doc, 'pageBreakBefore'));
            $heading->insertBefore($properties, $heading->firstChild);
            $p->parentNode->insertBefore($heading, $p);
            $p->parentNode->insertBefore($this->paragraph($doc, 'Nomor: '.$bast->number), $p);
        }
        $p->parentNode->replaceChild($this->table($doc, $bast->assetsSnapshot()), $p);
    }

    /** Replace text across Word runs without replacing raw XML or evaluating code. */
    private function fillPart(DOMDocument $doc, Bast $bast, array $values, array &$seen, bool $main): void
    {
        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('w', self::W);
        foreach (iterator_to_array($xpath->query('//w:p')) as $p) {
            $nodes = [];
            $text = '';
            foreach ($xpath->query('.//w:t', $p) as $node) {
                $parent = $node->parentNode;
                while ($parent && ! ($parent->namespaceURI === self::W && $parent->localName === 'p')) {
                    $parent = $parent->parentNode;
                }
                if ($parent !== $p) {
                    continue;
                }
                $nodes[] = [$node, strlen($text), strlen($node->textContent)];
                $text .= $node->textContent;
            }
            preg_match_all('/\{[^{}\r\n]+\}/u', $text, $matches, PREG_OFFSET_CAPTURE);
            foreach (array_reverse($matches[0]) as [$token, $offset]) {
                if ($token === '{daftar_aset}') {
                    if (trim($text) !== $token || isset($seen[$token])) {
                        $this->fail('Gunakan {daftar_aset} satu kali, pada paragraf tersendiri.');
                    }
                    $this->replaceList($doc, $p, $bast, $main);
                    $seen[$token] = true;
                    break;
                }
                if (! array_key_exists($token, $values)) {
                    $this->fail('Placeholder Word tidak dikenal atau tidak sesuai jumlah aset: '.$token.'.');
                }
                $seen[$token] = true;
                $end = $offset + strlen($token);
                foreach ($nodes as [$node, $start, $length]) {
                    if ($start >= $end || $start + $length <= $offset) {
                        continue;
                    }
                    $current = $node->textContent;
                    $before = max(0, $offset - $start);
                    $after = min($length, $end - $start);
                    $insert = $offset >= $start ? $values[$token] : '';
                    $node->textContent = substr($current, 0, $before).$insert.substr($current, $after);
                    $node->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
                }
            }
        }
    }

    /** Work only on a private copy; reject dangerous package entries and external references. */
    public function fill(string $path, Bast $bast): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CHECKCONS) !== true) {
            $this->fail('File Word .docx tidak dapat dibaca. Simpan ulang di Microsoft Word.');
        }
        try {
            if ($zip->numFiles > 500 || $zip->locateName('word/document.xml') === false || $zip->locateName('[Content_Types].xml') === false) {
                $this->fail('Struktur file .docx tidak valid.');
            }
            $size = 0;
            $names = [];
            $parts = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false || $stat['size'] < 0) {
                    $this->fail('Struktur file Word tidak valid.');
                }
                $name = $stat['name'];
                if ($zip->getExternalAttributesIndex($i, $system, $attributes) && $system === ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000) {
                    $this->fail('File Word tidak boleh memuat symbolic link.');
                }
                $size += $stat['size'];
                if ($size > 20 * 1024 * 1024 || isset($names[strtolower($name)]) || preg_match('~(^/|\\\\|(^|/)\.\.(/|$)|[\x00-\x1f])~', $name) ||
                    preg_match('~(^|/)(embeddings|activeX|vba[^/]*|macros|altChunk)(/|$)~i', $name) ||
                    ! empty($stat['encryption_method'])) {
                    $this->fail('Word terlalu kompleks, terenkripsi, atau memuat komponen yang tidak diizinkan.');
                }
                $names[strtolower($name)] = true;
                if (! preg_match('/\.(xml|rels)$/i', $name)) {
                    if (! str_ends_with($name, '/') && ! preg_match('~^(word/media/|docProps/thumbnail\.)(?:[^/]*\.)?(png|jpe?g|gif|bmp)$~i', $name)) {
                        $this->fail('Word memuat komponen biner yang tidak didukung. Gunakan gambar PNG/JPG dan dokumen biasa.');
                    }

                    continue;
                }
                $bytes = $zip->getFromIndex($i, 20 * 1024 * 1024 + 1);
                if ($bytes === false || strlen($bytes) !== $stat['size']) {
                    $this->fail('File Word rusak atau terenkripsi.');
                }
                $doc = $this->xml($bytes);
                if ($name === '[Content_Types].xml' && (! str_contains($bytes, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml') || preg_match('/macroEnabled|vbaProject|activeX/i', $bytes))) {
                    $this->fail('Hanya dokumen Word .docx tanpa makro yang didukung.');
                }
                $xpath = new DOMXPath($doc);
                if ($xpath->query('//*[local-name()="Relationship" and (translate(@TargetMode,"EXTERNAL","external")="external" or contains(@Target,":") or starts-with(@Target,"//"))]')->length ||
                    $xpath->query('//*[local-name()="altChunk" or local-name()="object" or local-name()="control" or local-name()="subDoc"]')->length) {
                    $this->fail('Word berisi tautan eksternal atau objek tertanam. Hapus tautan/objek tersebut terlebih dahulu.');
                }
                // Dynamic Word fields can fetch external data; only page numbering is allowed.
                foreach ($xpath->query('//*[local-name()="instrText" or local-name()="fldSimple"]') as $field) {
                    $instruction = $field->localName === 'fldSimple' ? $field->getAttributeNS(self::W, 'instr') : $field->textContent;
                    $instruction = strtoupper(preg_replace('/\s+/', ' ', trim($instruction)));
                    if (! in_array($instruction, ['PAGE', 'NUMPAGES', 'PAGE \* MERGEFORMAT', 'NUMPAGES \* MERGEFORMAT', 'PAGE \* ARABIC', 'NUMPAGES \* ARABIC'], true)) {
                        $this->fail('Word berisi field dinamis yang tidak didukung. Gunakan teks biasa dan placeholder ASETRA.');
                    }
                }
                if (preg_match('~^word/(document|header\d+|footer\d+)\.xml$~', $name)) {
                    $parts[$name] = $doc;
                }
            }
            $values = $this->values($bast);
            $seen = [];
            foreach ($parts as $name => $doc) {
                $this->fillPart($doc, $bast, $values, $seen, $name === 'word/document.xml');
                if (! $zip->addFromString($name, $doc->saveXML())) {
                    $this->fail('File Word tidak dapat diperbarui.');
                }
            }
            foreach (['{nomor}', '{tanggal}'] as $token) {
                if (! isset($seen[$token])) {
                    $this->fail('Word wajib memuat placeholder '.$token.'.');
                }
            }
            if (! isset($seen['{daftar_aset}']) && (count($bast->assetsSnapshot()) > 1 || ! isset($seen['{id_aset}']))) {
                $this->fail('Gunakan {daftar_aset} untuk multi-aset; satu aset boleh menggunakan {id_aset}.');
            }
        } finally {
            if (! $zip->close()) {
                $this->fail('File Word hasil pengisian tidak dapat disimpan.');
            }
        }
    }
}
