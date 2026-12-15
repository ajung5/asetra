<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * A Word editing interchange for the five preset text fields, not an executable
 * Word document template. Only text is imported; the normal Asetra layout stays.
 */
final class BastPresetWord
{
    private const NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const LABELS = [
        'title' => 'Judul dokumen',
        'opening' => 'Paragraf pembuka',
        'transfer' => 'Narasi serah terima',
        'terms' => 'Ketentuan / klausul',
        'closing' => 'Paragraf penutup',
    ];

    private const MAX_XML = 512 * 1024;

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['preset_word' => $message]);
    }

    private function paragraph(string $text, bool $bold = false): string
    {
        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<w:p><w:r>'.($bold ? '<w:rPr><w:b/></w:rPr>' : '').'<w:t xml:space="preserve">'.$escaped.'</w:t></w:r></w:p>';
    }

    public function export(array $content): string
    {
        $rows = '';
        foreach (self::LABELS as $field => $label) {
            $paragraphs = '';
            foreach (preg_split('/\R/u', $content[$field] ?? '') as $line) {
                $paragraphs .= $this->paragraph($line);
            }
            $rows .= '<w:tr><w:tc><w:tcPr><w:tcW w:w="2500" w:type="dxa"/></w:tcPr>'.$this->paragraph($label, true).'</w:tc>'
                .'<w:tc><w:tcPr><w:tcW w:w="6500" w:type="dxa"/></w:tcPr>'.$paragraphs.'</w:tc></w:tr>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="'.self::NS.'"><w:body>'
            .$this->paragraph('ASETRA — Edit redaksi preset BAST/BAP', true)
            .$this->paragraph('Edit kolom kanan saja. Jangan ubah label di kiri atau placeholder dinamis. Ketik nomor klausul secara manual. Format teks Word tidak diimpor; tata letak PDF mengikuti Asetra.')
            .'<w:tbl><w:tblPr><w:tblW w:w="9000" w:type="dxa"/><w:tblBorders><w:top w:val="single" w:sz="4"/><w:left w:val="single" w:sz="4"/><w:bottom w:val="single" w:sz="4"/><w:right w:val="single" w:sz="4"/><w:insideH w:val="single" w:sz="4"/><w:insideV w:val="single" w:sz="4"/></w:tblBorders></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="2500"/><w:gridCol w:w="6500"/></w:tblGrid>'.$rows.'</w:tbl>'
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1000" w:right="1100" w:bottom="1000" w:left="1100"/></w:sectPr></w:body></w:document>';
        $path = tempnam(sys_get_temp_dir(), 'asetra-preset-');
        if ($path === false) {
            $this->fail('Gagal menyiapkan file Word.');
        }
        $zip = new ZipArchive;
        try {
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                $this->fail('Gagal membuat file Word.');
            }
            $parts = [
                '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
                '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
                'word/document.xml' => $xml,
            ];
            $ok = true;
            foreach ($parts as $name => $bytes) {
                $ok = $zip->addFromString($name, $bytes) && $ok;
            }
            if (! $zip->close() || ! $ok || ($bytes = file_get_contents($path)) === false) {
                $this->fail('Gagal menyimpan file Word.');
            }

            return $bytes;
        } finally {
            @unlink($path);
        }
    }

    private function readXml(ZipArchive $zip, string $entry): DOMDocument
    {
        $stat = $zip->statName($entry);
        if ($stat === false || $stat['size'] < 1 || $stat['size'] > self::MAX_XML || ! empty($stat['encryption_method'])) {
            $this->fail('File Word rusak, terenkripsi, atau terlalu kompleks.');
        }
        $bytes = $zip->getFromName($entry, $stat['size'] + 1);
        $doc = new DOMDocument;
        if ($bytes === false || strlen($bytes) !== $stat['size'] || preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $bytes)
            || ! @$doc->loadXML($bytes, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $doc->doctype !== null) {
            $this->fail('Struktur XML Word tidak dapat dibaca.');
        }

        return $doc;
    }

    private function cellText(DOMXPath $xpath, DOMElement $cell, bool $body = false): string
    {
        if ($xpath->query('.//w:tbl|.//w:ins|.//w:del|.//w:drawing|.//w:object|.//w:fldSimple|.//w:instrText|.//w:numPr', $cell)->length) {
            $this->fail('Gunakan teks biasa tanpa tabel tambahan, objek, track changes, atau daftar otomatis dalam kolom redaksi.');
        }
        $lines = [];
        foreach ($xpath->query('./w:p', $cell) as $p) {
            $line = '';
            foreach ($xpath->query('.//w:t|.//w:br|.//w:cr|.//w:tab', $p) as $node) {
                $line .= match ($node->localName) {
                    'br', 'cr' => "\n",
                    'tab' => "\t",
                    default => $node->textContent,
                };
            }
            $lines[] = $line;
        }

        return $body ? implode("\n", $lines) : trim(implode(' ', $lines));
    }

    public function import(UploadedFile $file): array
    {
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath(), ZipArchive::CHECKCONS) !== true) {
            $this->fail('File harus berupa .docx yang valid.');
        }
        try {
            if ($zip->numFiles > 200) {
                $this->fail('File Word terlalu kompleks.');
            }
            $types = $this->readXml($zip, '[Content_Types].xml');
            $typesXpath = new DOMXPath($types);
            if (! $typesXpath->query('//*[local-name()="Override" and @PartName="/word/document.xml" and @ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"]')->length) {
                $this->fail('Hanya dokumen Word .docx tanpa makro yang dapat diimpor.');
            }
            $doc = $this->readXml($zip, 'word/document.xml');
            $xpath = new DOMXPath($doc);
            $xpath->registerNamespace('w', self::NS);
            $tables = $xpath->query('/w:document/w:body/w:tbl');
            if ($tables->length !== 1) {
                $this->fail('Gunakan file dari tombol Unduh Word dan pertahankan tabel redaksi.');
            }
            $rows = $xpath->query('./w:tr', $tables->item(0));
            if ($rows->length !== count(self::LABELS)) {
                $this->fail('Pertahankan kelima baris redaksi pada tabel Word.');
            }
            $fields = [];
            foreach ($rows as $row) {
                $cells = $xpath->query('./w:tc', $row);
                if ($cells->length !== 2) {
                    $this->fail('Setiap baris wajib memiliki dua kolom.');
                }
                $label = $this->cellText($xpath, $cells->item(0));
                $field = array_search($label, self::LABELS, true);
                if ($field === false || array_key_exists($field, $fields)) {
                    $this->fail('Label redaksi berubah atau berulang. Gunakan file Word yang diunduh dari Asetra.');
                }
                $fields[$field] = $this->cellText($xpath, $cells->item(1), true);
            }

            return $fields;
        } finally {
            $zip->close();
        }
    }
}
