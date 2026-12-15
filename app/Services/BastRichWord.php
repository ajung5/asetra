<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/** Import the document body, basic direct formatting and tables. Never execute Word fields. */
final class BastRichWord
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['preset_word' => $message]);
    }

    private function xml(ZipArchive $zip, string $name, int $limit = 1048576): DOMDocument
    {
        $stat = $zip->statName($name);
        if (! $stat || $stat['size'] < 1 || $stat['size'] > $limit || ! empty($stat['encryption_method'])) $this->fail('Komponen Word rusak, terlalu besar, atau terenkripsi.');
        $raw = $zip->getFromName($name, $stat['size'] + 1);
        $doc = new DOMDocument;
        if (! is_string($raw) || strlen($raw) !== $stat['size'] || preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $raw) || ! @$doc->loadXML($raw, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $doc->doctype !== null) $this->fail('XML Word tidak valid.');
        return $doc;
    }

    private function q(DOMXPath $xpath, string $expr, DOMElement $node): ?DOMElement
    {
        $match = $xpath->query($expr, $node)->item(0);
        return $match instanceof DOMElement ? $match : null;
    }

    private function val(?DOMElement $node, string $attribute = 'val'): string
    {
        return $node?->getAttributeNS(self::W, $attribute) ?? '';
    }

    private function enabled(?DOMElement $node): bool
    {
        return $node !== null && ! in_array(strtolower($this->val($node)), ['0','false','off','none'], true);
    }

    private function paragraph(DOMXPath $xp, DOMElement $p): string
    {
        $align = $this->val($this->q($xp, './w:pPr/w:jc', $p));
        $align = match ($align) { 'both' => 'justify', 'center','left','right' => $align, default => '' };
        $styles = $align ? 'text-align:'.$align : '';
        $styleId = $this->val($this->q($xp, './w:pPr/w:pStyle', $p));
        $tag = preg_match('/^(?:heading|judul)([1-6])$/i', $styleId, $m) ? 'h'.$m[1] : 'p';
        $html = '';
        $break = false;
        foreach ($xp->query('.//w:r', $p) as $run) {
            if ($xp->query('ancestor::w:del|ancestor::w:moveFrom|ancestor::w:txbxContent', $run)->length) continue;
            $value = '';
            foreach ($xp->query('./w:t|./w:br|./w:cr|./w:tab', $run) as $node) {
                if ($node->localName === 't') $value .= e($node->textContent);
                elseif ($node->localName === 'tab') $value .= '&nbsp;&nbsp;&nbsp;&nbsp;';
                elseif ($node->localName === 'br' && $this->val($node, 'type') === 'page') { $break = true; }
                else $value .= '<br>';
            }
            $rp = $this->q($xp, './w:rPr', $run);
            if ($rp) {
                foreach (['b'=>'strong','i'=>'em','u'=>'u','strike'=>'s'] as $name=>$markup) if ($this->enabled($this->q($xp, './w:'.$name, $rp))) $value = '<'.$markup.'>'.$value.'</'.$markup.'>';
                $css = [];
                $font = $this->val($this->q($xp, './w:rFonts', $rp), 'ascii');
                if (preg_match('/^[a-zA-Z][a-zA-Z0-9 -]{0,29}$/D', $font)) $css[] = 'font-family:'.$font;
                $size = $this->val($this->q($xp, './w:sz', $rp));
                if (ctype_digit($size) && (int)$size >= 12 && (int)$size <= 96) $css[] = 'font-size:'.((int)$size / 2).'pt';
                $color = $this->val($this->q($xp, './w:color', $rp));
                if (preg_match('/^[0-9a-f]{6}$/iD', $color)) $css[] = 'color:#'.$color;
                if ($css) $value = '<span style="'.e(implode(';', $css)).'">'.$value.'</span>';
            }
            $html .= $value;
        }
        // Word may split a placeholder across formatted runs. Restore the token in one text node.
        $html = preg_replace_callback('/\{(?:[^{}<>]|<\/?(?:span|strong|em|u|s)(?:\s[^>]*)?>)*\}/u', function ($m) {
            $plain = html_entity_decode(strip_tags($m[0]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return in_array($plain, BastRichPreset::TOKENS, true) ? e($plain) : $m[0];
        }, $html) ?? $html;
        $page = $this->enabled($this->q($xp, './w:pPr/w:pageBreakBefore', $p));
        $list = $this->q($xp, './w:pPr/w:numPr', $p) !== null;
        if ($list && $html !== '') $html = '• '.$html;
        return ($page ? '<div class="asetra-page-break">Batas halaman</div>' : '').'<'.$tag.($styles ? ' style="'.$styles.'"' : '').'>'.($html ?: '<br>').'</'.$tag.'>'.($break ? '<div class="asetra-page-break">Batas halaman</div>' : '');
    }

    public function import(UploadedFile $file): string
    {
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath(), ZipArchive::CHECKCONS) !== true) $this->fail('File .docx tidak valid.');
        try {
            if ($zip->numFiles > 300) $this->fail('Word terlalu kompleks.');
            $names = []; $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! $stat || $stat['size'] < 0 || isset($names[strtolower($stat['name'])]) || ! empty($stat['encryption_method']) || preg_match('~(^/|\\\\|(^|/)\.\.(/|$)|[\x00-\x1f]|(?:^|/)(?:vba[^/]*|activex|embeddings)(?:/|$))~i', $stat['name'])) $this->fail('Arsip Word memuat komponen yang tidak didukung.');
                $names[strtolower($stat['name'])] = true;
                $total += $stat['size'];
                if ($total > 20 * 1024 * 1024) $this->fail('Arsip Word terlalu besar.');
            }
            $types = new DOMXPath($this->xml($zip, '[Content_Types].xml', 131072));
            if (! $types->query('//*[local-name()="Override" and @PartName="/word/document.xml" and @ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"]')->length) $this->fail('Hanya Word .docx tanpa makro yang didukung.');
            $doc = $this->xml($zip, 'word/document.xml');
            $xp = new DOMXPath($doc);
            $xp->registerNamespace('w', self::W);
            if ($xp->query('//w:altChunk|//w:object|//w:control|//w:fldSimple|//w:instrText')->length) $this->fail('Hapus objek tertanam dan field dinamis Word sebelum mengimpor.');
            $html = '';
            foreach ($xp->query('/w:document/w:body/*') as $node) {
                if ($node->localName === 'p') $html .= $this->paragraph($xp, $node);
                elseif ($node->localName === 'tbl') {
                    $html .= '<table><tbody>';
                    foreach ($xp->query('./w:tr', $node) as $row) {
                        $html .= '<tr>';
                        foreach ($xp->query('./w:tc', $row) as $cell) {
                            $span = $this->val($this->q($xp, './w:tcPr/w:gridSpan', $cell));
                            $html .= '<td'.(ctype_digit($span) && (int)$span <= 20 && (int)$span > 1 ? ' colspan="'.$span.'"' : '').'>';
                            foreach ($xp->query('./w:p', $cell) as $p) $html .= $this->paragraph($xp, $p);
                            $html .= '</td>';
                        }
                        $html .= '</tr>';
                    }
                    $html .= '</tbody></table>';
                }
                if (strlen($html) > BastRichPreset::MAX_BYTES) $this->fail('Hasil impor terlalu besar.');
            }
            if (trim(strip_tags($html)) === '') $this->fail('Tidak ada isi teks yang dapat diimpor.');
            return BastRichPreset::sanitize($html);
        } finally {
            $zip->close();
        }
    }
}
