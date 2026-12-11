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

    private const MAX_XML_BYTES = 2 * 1024 * 1024;

    private const MAX_TOTAL_XML_BYTES = 4 * 1024 * 1024;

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
        $multi = count($items) > 1;
        $widths = $multi ? array_map(static fn ($mm) => (int) round($mm * 1440 / 25.4), array_values(BastAppendix::COLUMNS)) : [500, 4000, 4000];
        $grid = $table->appendChild($this->element($doc, 'tblGrid'));
        foreach ($widths as $columnWidth) {
            $column = $grid->appendChild($this->element($doc, 'gridCol'));
            $column->setAttributeNS(self::W, 'w:w', (string) $columnWidth);
        }
        if ($multi) {
            $rows = [array_map(static fn ($label) => [$label], array_keys(BastAppendix::COLUMNS)), ...BastAppendix::rows($items)];
        } else {
            $rows = [[['No.'], ['Identitas aset'], ['Rincian aset']]];
            foreach ($items as $i => $asset) {
                $rows[] = [
                    [(string) ($i + 1)],
                    [$asset['name'] ?? '—', 'ID: '.($asset['inventory_id'] ?? '—'), 'Kode: '.($asset['code'] ?? '—'), 'Merek/tipe: '.($asset['brand'] ?? '—').' / '.($asset['model'] ?? '—'), 'Tahun: '.$this->year($asset)],
                    ['SN: '.($asset['serial'] ?? '—'), 'IMEI: '.($asset['imei'] ?? '—'), 'Jumlah: 1 '.($asset['unit'] ?? 'unit'), 'Kondisi: '.($asset['condition'] ?? '—'), 'Kelengkapan: '.($asset['accessories'] ?? '—')],
                ];
            }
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
                $width->setAttributeNS(self::W, 'w:w', (string) $widths[$column]);
                if ($multi && $i === 0) {
                    $shade = $tcPr->appendChild($this->element($doc, 'shd'));
                    $shade->setAttributeNS(self::W, 'w:fill', 'EDEDED');
                }
                if ($multi) {
                    $tcPr->appendChild($this->element($doc, 'vAlign'))->setAttributeNS(self::W, 'w:val', 'center');
                }
                foreach ($lines as $lineIndex => $line) {
                    $value = preg_replace('/\s+/u', ' ', (string) $line) ?? '—';
                    $name = $multi && $i !== 0 && $column === 1 && $lineIndex === 0;
                    $cell->appendChild($multi ? $this->styledParagraph($doc, $value, $name ? 20 : 19, $i === 0 || $name, $i === 0 || in_array($column, [0, 2, 3, 4, 5, 6], true)) : $this->paragraph($doc, $value));
                }
            }
        }

        return $table;
    }

    private function styledParagraph(DOMDocument $doc, string $text, int $halfPoints = 20, bool $bold = false, bool $center = false): DOMElement
    {
        $p = $this->paragraph($doc, $text);
        $pPr = $this->element($doc, 'pPr');
        $spacing = $pPr->appendChild($this->element($doc, 'spacing'));
        $spacing->setAttributeNS(self::W, 'w:after', '40');
        $spacing->setAttributeNS(self::W, 'w:line', '240');
        $spacing->setAttributeNS(self::W, 'w:lineRule', 'auto');
        if ($center) {
            $pPr->appendChild($this->element($doc, 'jc'))->setAttributeNS(self::W, 'w:val', 'center');
        }
        $run = $p->firstChild;
        $p->insertBefore($pPr, $run);
        $rPr = $this->element($doc, 'rPr');
        $rPr->appendChild($this->element($doc, 'rFonts'))->setAttributeNS(self::W, 'w:ascii', 'Arial');
        if ($bold) {
            $rPr->appendChild($this->element($doc, 'b'));
        }
        $rPr->appendChild($this->element($doc, 'sz'))->setAttributeNS(self::W, 'w:val', (string) $halfPoints);
        $run->insertBefore($rPr, $run->firstChild);

        return $p;
    }

    /** Close the preceding Word section unchanged and switch only the appendix to A4 landscape. */
    private function landscapeAppendix(DOMDocument $doc, DOMElement $p): void
    {
        $body = $p->parentNode;
        $section = null;
        foreach ($body->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'sectPr') {
                $section = $child;
            }
        }
        if (! $section) {
            $section = $body->appendChild($this->element($doc, 'sectPr'));
        }
        $break = $this->element($doc, 'p');
        $pPr = $break->appendChild($this->element($doc, 'pPr'));
        $pPr->appendChild($section->cloneNode(true));
        $body->insertBefore($break, $p);

        foreach (iterator_to_array($section->childNodes) as $child) {
            if ($child instanceof DOMElement && in_array($child->localName, ['type', 'pgSz', 'pgMar', 'cols', 'pgNumType', 'titlePg'], true)) {
                $section->removeChild($child);
            }
        }
        // Insert in OOXML section order, before other optional section properties.
        $next = $section->firstChild;
        while ($next && ($next->nodeType !== XML_ELEMENT_NODE || in_array($next->localName, ['headerReference', 'footerReference', 'footnotePr', 'endnotePr'], true))) {
            $next = $next->nextSibling;
        }
        $type = $section->insertBefore($this->element($doc, 'type'), $next);
        $type->setAttributeNS(self::W, 'w:val', 'nextPage');
        $size = $section->insertBefore($this->element($doc, 'pgSz'), $next);
        foreach (['w' => '16838', 'h' => '11906', 'orient' => 'landscape'] as $attribute => $value) {
            $size->setAttributeNS(self::W, 'w:'.$attribute, $value);
        }
        $margin = $section->insertBefore($this->element($doc, 'pgMar'), $next);
        foreach (['top' => '822', 'bottom' => '794', 'left' => '964', 'right' => '964', 'header' => '360', 'footer' => '360', 'gutter' => '0'] as $attribute => $value) {
            $margin->setAttributeNS(self::W, 'w:'.$attribute, $value);
        }
    }

    /** A borderless 158/105 mm metadata row matching the landscape reference. */
    private function appendixMetadata(DOMDocument $doc, Bast $bast): DOMElement
    {
        $table = $this->element($doc, 'tbl');
        $props = $table->appendChild($this->element($doc, 'tblPr'));
        $width = $props->appendChild($this->element($doc, 'tblW'));
        $width->setAttributeNS(self::W, 'w:type', 'dxa');
        $width->setAttributeNS(self::W, 'w:w', '14910');
        $borders = $props->appendChild($this->element($doc, 'tblBorders'));
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $edge) {
            $borders->appendChild($this->element($doc, $edge))->setAttributeNS(self::W, 'w:val', 'nil');
        }
        $props->appendChild($this->element($doc, 'tblLayout'))->setAttributeNS(self::W, 'w:type', 'fixed');
        $grid = $table->appendChild($this->element($doc, 'tblGrid'));
        $row = $table->appendChild($this->element($doc, 'tr'));
        foreach ([['Nomor: '.$bast->number, 8957, 'left'], ['Tanggal: '.$bast->occurred_at->format('d-m-Y'), 5953, 'right']] as [$label, $twips, $align]) {
            $grid->appendChild($this->element($doc, 'gridCol'))->setAttributeNS(self::W, 'w:w', (string) $twips);
            $cell = $row->appendChild($this->element($doc, 'tc'));
            $tcPr = $cell->appendChild($this->element($doc, 'tcPr'));
            $tcW = $tcPr->appendChild($this->element($doc, 'tcW'));
            $tcW->setAttributeNS(self::W, 'w:type', 'dxa');
            $tcW->setAttributeNS(self::W, 'w:w', (string) $twips);
            $tcPr->appendChild($this->element($doc, 'vAlign'))->setAttributeNS(self::W, 'w:val', 'center');
            $paragraph = $this->styledParagraph($doc, $label, 20);
            $paragraph->firstChild->appendChild($this->element($doc, 'jc'))->setAttributeNS(self::W, 'w:val', $align);
            $cell->appendChild($paragraph);
        }

        return $table;
    }

    private function appendixSignatures(DOMDocument $doc, Bast $bast): DOMElement
    {
        $table = $this->element($doc, 'tbl');
        $props = $table->appendChild($this->element($doc, 'tblPr'));
        $width = $props->appendChild($this->element($doc, 'tblW'));
        $width->setAttributeNS(self::W, 'w:type', 'pct');
        $width->setAttributeNS(self::W, 'w:w', '5000');
        $grid = $table->appendChild($this->element($doc, 'tblGrid'));
        $tr = $table->appendChild($this->element($doc, 'tr'));
        $tr->appendChild($this->element($doc, 'trPr'))->appendChild($this->element($doc, 'cantSplit'));
        foreach (BastAppendix::parties($bast) as $index => $party) {
            $grid->appendChild($this->element($doc, 'gridCol'))->setAttributeNS(self::W, 'w:w', '7455');
            $cell = $tr->appendChild($this->element($doc, 'tc'));
            $cell->appendChild($this->styledParagraph($doc, $index === 0 ? 'PIHAK PENYERAH' : 'PIHAK PENERIMA', 21, true, true));
            $cell->appendChild($this->styledParagraph($doc, $index === 0 ? 'Yang Menyerahkan' : 'Yang Menerima', 20, false, true));
            for ($i = 0; $i < 4; $i++) {
                $cell->appendChild($this->styledParagraph($doc, '', 20, false, true));
            }
            $cell->appendChild($this->styledParagraph($doc, $party['name'] ?? '—', 21, true, true));
            $cell->appendChild($this->styledParagraph($doc, 'NIP. '.($party['nip'] ?? '—'), 20, false, true));
            $cell->appendChild($this->styledParagraph($doc, $party['position'] ?? '—', 20, false, true));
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
            $this->landscapeAppendix($doc, $p);
            $body = $p->parentNode;
            $body->insertBefore($this->styledParagraph($doc, BastAppendix::title($bast), 23, true, true), $p);
            $body->insertBefore($this->appendixMetadata($doc, $bast), $p);
            $sectionTitle = $bast->type === 'return' ? 'RINCIAN BARANG YANG DIKEMBALIKAN' : 'RINCIAN BARANG YANG DISERAHTERIMAKAN';
            $body->insertBefore($this->styledParagraph($doc, $sectionTitle, 21, true), $p);
            $body->insertBefore($this->table($doc, $bast->assetsSnapshot()), $p);
            $body->insertBefore($this->styledParagraph($doc, 'Catatan pemeriksaan dan tindak lanjut yang disepakati:', 20, true), $p);
            $notes = $bast->snapshot['appendix_notes'] ?? '';
            $lines = filled($notes) ? explode("\n", $notes) : array_fill(0, 2, str_repeat('.', 160));
            foreach ($lines as $line) {
                $body->insertBefore($this->styledParagraph($doc, $line, 19), $p);
            }
            $body->insertBefore($this->appendixSignatures($doc, $bast), $p);
            $body->removeChild($p);

            return;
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
            $xmlEntries = [];
            $xmlSize = 0;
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
                $xmlSize += $stat['size'];
                if ($stat['size'] > self::MAX_XML_BYTES || $xmlSize > self::MAX_TOTAL_XML_BYTES) {
                    $this->fail('Isi Word terlalu besar atau kompleks. Coba sederhanakan dokumen, lalu unggah lagi.');
                }
                if ($stat['size'] === 0) {
                    $this->fail('File Word rusak atau memiliki komponen XML kosong.');
                }
                $xmlEntries[] = [$i, $name, $stat['size']];
            }
            // Validate the entire archive before decompressing any XML. PHP ZIP
            // may allocate the requested length even for a tiny entry.
            foreach ($xmlEntries as [$i, $name, $entrySize]) {
                $bytes = $zip->getFromIndex($i, $entrySize + 1);
                if ($bytes === false || strlen($bytes) !== $entrySize) {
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
                unset($bytes, $xpath, $doc, $field);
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
