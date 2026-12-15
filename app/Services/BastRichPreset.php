<?php

namespace App\Services;

use App\Models\Bast;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;
use Illuminate\Validation\ValidationException;

final class BastRichPreset
{
    public const MAX_BYTES = 450000;

    public const TOKENS = [
        '{nomor}', '{tanggal}', '{jenis_dokumen}', '{unit_pemilik}', '{unit_pengguna}',
        '{pengguna}', '{penanggung_jawab}', '{pihak_penyerah}', '{nip_penyerah}', '{jabatan_penyerah}',
        '{pihak_penerima}', '{nip_penerima}', '{jabatan_penerima}', '{jumlah_aset}', '{nama_aset}',
        '{id_aset}', '{kode_aset}', '{merek}', '{tipe}', '{serial_number}', '{imei}', '{kondisi}',
        '{kelengkapan}', '{satuan}', '{tahun_perolehan}', '{daftar_aset}', '{catatan_lampiran}',
    ];

    private const SINGLE = ['{nama_aset}', '{id_aset}', '{kode_aset}', '{merek}', '{tipe}', '{serial_number}', '{imei}', '{kondisi}', '{kelengkapan}', '{satuan}', '{tahun_perolehan}'];
    private const TAGS = ['p','div','span','br','hr','h1','h2','h3','h4','h5','h6','b','strong','i','em','u','s','strike','sub','sup','font','ol','ul','li','table','thead','tbody','tfoot','tr','td','th','img','blockquote'];
    private const DROP = ['script','style','iframe','frame','object','embed','svg','math','form','input','button','textarea','select','option','link','meta','base','template','audio','video','source','canvas'];

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['rich_html' => $message]);
    }

    private static function parse(string $html): DOMDocument
    {
        if (strlen($html) > self::MAX_BYTES || ! mb_check_encoding($html, 'UTF-8') || str_contains($html, "\0") || preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $html)) {
            self::fail('Dokumen terlalu besar atau memuat struktur HTML tidak didukung.');
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        if (! @$doc->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            self::fail('Isi dokumen tidak dapat dibaca.');
        }
        return $doc;
    }

    private static function styles(string $style): string
    {
        $out = [];
        foreach (explode(';', $style) as $declaration) {
            $pair = explode(':', $declaration, 2);
            if (count($pair) !== 2) continue;
            $key = strtolower(trim($pair[0]));
            $value = trim($pair[1]);
            $lower = strtolower($value);
            $valid = match ($key) {
                'text-align' => in_array($lower, ['left','right','center','justify'], true),
                'font-family' => preg_match('/^(?:["\x27]?[a-z][a-z0-9 -]{0,29}["\x27]?)(?:\s*,\s*["\x27]?[a-z][a-z0-9 -]{0,29}["\x27]?){0,3}$/iD', $value) === 1,
                'font-size' => preg_match('/^(\d{1,2}(?:\.\d{1,2})?)(px|pt)$/iD', $value, $m) === 1 && (float) $m[1] >= 6 && (float) $m[1] <= 48,
                'font-weight' => in_array($lower, ['normal','bold','400','500','600','700'], true),
                'font-style' => in_array($lower, ['normal','italic'], true),
                'text-decoration' => in_array($lower, ['none','underline','line-through','underline line-through'], true),
                'color','background-color' => preg_match('/^(#[0-9a-f]{3}(?:[0-9a-f]{3})?|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|black|white|red|blue|green|transparent)$/iD', $value) === 1,
                'margin-left','padding-left','text-indent' => preg_match('/^(\d{1,3}(?:\.\d{1,2})?)(px|pt|mm)$/iD', $value, $m) === 1 && (float) $m[1] <= 120,
                'line-height' => preg_match('/^[1-2](?:\.\d{1,2})?$/D', $value) === 1,
                'width' => preg_match('/^(\d{1,3}(?:\.\d{1,2})?)%$/D', $value, $m) === 1 && (float) $m[1] <= 100,
                'vertical-align' => in_array($lower, ['top','middle','bottom'], true),
                default => false,
            };
            if ($valid) $out[] = $key.':'.$value;
        }
        return implode(';', $out);
    }

    private static function copy(DOMNode $source, DOMNode $target, DOMDocument $out, int $depth, int &$count, int &$imageBytes): void
    {
        if (++$count > 8000 || $depth > 45) self::fail('Struktur dokumen terlalu kompleks.');
        if ($source instanceof DOMText) {
            $target->appendChild($out->createTextNode($source->data));
            return;
        }
        if (! $source instanceof DOMElement) return;
        $tag = strtolower($source->tagName);
        if (in_array($tag, self::DROP, true)) return;
        if (! in_array($tag, self::TAGS, true)) {
            foreach ($source->childNodes as $child) self::copy($child, $target, $out, $depth + 1, $count, $imageBytes);
            return;
        }
        $node = $out->createElement($tag);
        if ($tag === 'img') {
            $src = $source->getAttribute('src');
            if (! preg_match('~^data:image/(png|jpeg);base64,([A-Za-z0-9+/=]+)$~D', $src, $m) || strlen($m[2]) > 190000) return;
            $bytes = base64_decode($m[2], true);
            $info = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
            if (! $info || $info['mime'] !== 'image/'.$m[1] || $info[0] * $info[1] > 3000000 || ($imageBytes += strlen($bytes)) > 250000) return;
            $node->setAttribute('src', 'data:image/'.$m[1].';base64,'.base64_encode($bytes));
            $node->setAttribute('alt', mb_substr($source->getAttribute('alt'), 0, 100));
            foreach (['width','height'] as $attr) {
                $v = $source->getAttribute($attr);
                if (ctype_digit($v) && (int)$v >= 1 && (int)$v <= 1000) $node->setAttribute($attr, $v);
            }
        }
        if (in_array($tag, ['td','th'], true)) {
            foreach (['colspan','rowspan'] as $attr) {
                $v = $source->getAttribute($attr);
                if (ctype_digit($v) && (int)$v >= 1 && (int)$v <= 20) $node->setAttribute($attr, $v);
            }
        }
        if ($tag === 'ol') {
            $v = $source->getAttribute('start');
            if (ctype_digit($v) && (int)$v >= 1 && (int)$v <= 999) $node->setAttribute('start', $v);
        }
        if ($tag === 'font') {
            $face = $source->getAttribute('face');
            if ($face && self::styles('font-family:'.$face) === 'font-family:'.$face) $node->setAttribute('face', $face);
            $size = $source->getAttribute('size');
            if (in_array($size, ['1','2','3','4','5','6','7'], true)) $node->setAttribute('size', $size);
            $color = $source->getAttribute('color');
            if ($color && self::styles('color:'.$color) === 'color:'.$color) $node->setAttribute('color', $color);
        }
        $style = self::styles($source->getAttribute('style'));
        if ($style !== '') $node->setAttribute('style', $style);
        if ($tag === 'table' && in_array('asetra-signature', preg_split('/\s+/', $source->getAttribute('class')), true)) $node->setAttribute('class', 'asetra-signature');
        if ($tag === 'div' && in_array('asetra-page-break', preg_split('/\s+/', $source->getAttribute('class')), true)) {
            $node->setAttribute('class', 'asetra-page-break');
            $node->appendChild($out->createTextNode('Batas halaman'));
            $target->appendChild($node);
            return;
        }
        $target->appendChild($node);
        foreach ($source->childNodes as $child) self::copy($child, $node, $out, $depth + 1, $count, $imageBytes);
    }

    private static function document(string $html): DOMDocument
    {
        $doc = self::parse($html);
        $out = new DOMDocument('1.0', 'UTF-8');
        $body = $out->appendChild($out->createElement('body'));
        $count = $images = 0;
        foreach ($doc->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $child) {
            self::copy($child, $body, $out, 0, $count, $images);
        }
        return $out;
    }

    private static function inner(DOMDocument $doc): string
    {
        $html = '';
        foreach ($doc->documentElement->childNodes as $child) $html .= $doc->saveHTML($child);
        return $html;
    }

    public static function sanitize(string $html): string
    {
        return self::inner(self::document($html));
    }

    public static function safeEditor(mixed $html): string
    {
        if (! is_string($html)) return '';
        try {
            return self::sanitize($html);
        } catch (ValidationException) {
            return '';
        }
    }

    private static function tokenBlocks(DOMDocument $doc): array
    {
        $blocks = [];
        foreach ((new DOMXPath($doc))->query('//p|//div') as $node) {
            if (trim($node->textContent) === '{daftar_aset}' && $node->getElementsByTagName('p')->length === 0 && $node->getElementsByTagName('div')->length === 0) $blocks[] = $node;
        }
        return $blocks;
    }

    public static function validate(string $html, string $scope, bool $appendAssets, bool $appendPhotos): array
    {
        $doc = self::document($html);
        $body = $doc->documentElement;
        preg_match_all('/\{[^{}]+\}/u', $body->textContent, $matches);
        $unknown = array_diff($matches[0], self::TOKENS);
        if ($unknown) self::fail('Placeholder tidak dikenal: '.implode(', ', array_unique($unknown)));
        $tokens = [];
        foreach ((new DOMXPath($doc))->query('//text()') as $text) {
            preg_match_all('/\{[^{}]+\}/u', $text->nodeValue, $m);
            array_push($tokens, ...$m[0]);
        }
        if ($matches[0] !== $tokens) self::fail('Placeholder harus utuh dalam satu format teks. Sisipkan ulang melalui toolbar.');
        $required = ['{nomor}','{tanggal}','{pihak_penyerah}','{pihak_penerima}'];
        if ($missing = array_diff($required, $tokens)) self::fail('Placeholder wajib: '.implode(', ', $missing));
        if ($scope === 'multiple' && array_intersect(self::SINGLE, $tokens)) self::fail('Gunakan daftar aset untuk multi-aset, bukan placeholder rincian aset tunggal.');
        $blocks = self::tokenBlocks($doc);
        $listCount = count(array_filter($tokens, fn ($t) => $t === '{daftar_aset}'));
        if ($listCount !== count($blocks) || $listCount > 1) self::fail('{daftar_aset} harus berada pada satu paragraf tersendiri dan hanya satu kali.');
        if ($appendAssets && $listCount) self::fail('Pilih satu: daftar aset di dalam dokumen atau lampiran daftar aset otomatis.');
        if ($scope === 'multiple' && ! $appendAssets && ! $listCount) self::fail('Multi-aset memerlukan daftar aset di dokumen atau lampiran otomatis.');
        if ($scope === 'single' && ! $appendAssets && ! $listCount && ! in_array('{nama_aset}', $tokens, true) && ! in_array('{id_aset}', $tokens, true)) self::fail('Tambahkan nama/ID aset, daftar aset, atau lampiran rincian.');
        $safeHtml = self::inner($doc);
        if (strlen($safeHtml) > self::MAX_BYTES) self::fail('Hasil sanitasi terlalu besar.');
        return ['format' => 'rich', 'html' => $safeHtml, 'append_assets' => $appendAssets, 'append_photos' => $appendPhotos];
    }

    private static function values(Bast $bast): array
    {
        $values = [];
        foreach (BastPresetText::TOKENS as $token) $values[$token] = BastPresetText::render($token, $bast);
        [$sender, $recipient] = BastAppendix::parties($bast);
        $a = $bast->assetsSnapshot()[0] ?? [];
        $values += [
            '{jenis_dokumen}' => $bast->type === 'return' ? 'BERITA ACARA PENGEMBALIAN' : 'BERITA ACARA SERAH TERIMA',
            '{nip_penyerah}' => $sender['nip'] ?? '—', '{jabatan_penyerah}' => $sender['position'] ?? '—',
            '{nip_penerima}' => $recipient['nip'] ?? '—', '{jabatan_penerima}' => $recipient['position'] ?? '—',
            '{catatan_lampiran}' => $bast->snapshot['appendix_notes'] ?? '—',
            '{tahun_perolehan}' => empty($a['acquired_at']) ? '—' : substr((string)$a['acquired_at'], 0, 4),
        ];
        foreach (BastWordTemplate::ASSET_TOKENS as $token => $key) $values[$token] = (string) ($a[$key] ?? '—');
        return $values;
    }

    public static function render(string $html, Bast $bast): string
    {
        $doc = self::document($html);
        // Replace only text nodes, not attributes or markup. DOM escapes transaction data.
        $values = self::values($bast);
        $blocks = self::tokenBlocks($doc);
        foreach ((new DOMXPath($doc))->query('//text()') as $text) $text->nodeValue = strtr($text->nodeValue, $values);
        foreach ($blocks as $block) {
            $table = $doc->createElement('table');
            $table->setAttribute('class', 'rich-asset-table');
            $thead = $table->appendChild($doc->createElement('thead'));
            $tr = $thead->appendChild($doc->createElement('tr'));
            foreach (['No.','Nama / Merek / Tipe','ID Barang','SN / IMEI','Kelengkapan','Kondisi'] as $label) {
                $tr->appendChild($doc->createElement('th'))->appendChild($doc->createTextNode($label));
            }
            $tbody = $table->appendChild($doc->createElement('tbody'));
            foreach (BastAppendix::rows($bast->assetsSnapshot()) as $row) {
                $tr = $tbody->appendChild($doc->createElement('tr'));
                foreach ([0,1,3,5,7,8] as $index) {
                    $td = $tr->appendChild($doc->createElement('td'));
                    foreach ($row[$index] as $i => $line) {
                        if ($i) $td->appendChild($doc->createElement('br'));
                        $td->appendChild($doc->createTextNode((string)$line));
                    }
                }
            }
            $block->parentNode?->replaceChild($table, $block);
        }
        return self::inner($doc);
    }

    public static function example(string $type, string $scope, string $style = 'standard', ?array $legacy = null): string
    {
        if ($style === 'blank') return '<p><br></p>';
        $c = $legacy ?? BastPresetText::defaults($type);
        $t = fn ($v) => nl2br(e($v ?? ''));
        $html = '<p style="text-align:center"><strong>'.$t($c['title']).'</strong></p><p style="text-align:center">NOMOR: {nomor}</p><p>'.$t($c['opening']).'</p><p>Nama: {pihak_penyerah}<br>NIP: {nip_penyerah}<br>Jabatan: {jabatan_penyerah}</p><p>'.$t($c['transfer']).'</p><p>Nama: {pihak_penerima}<br>NIP: {nip_penerima}<br>Jabatan: {jabatan_penerima}</p>';
        if ($style === 'pasal' || $style === 'appendix') {
            $html .= '<h3 style="text-align:center">PASAL 1<br>OBJEK SERAH TERIMA</h3><p>Jumlah barang yang diserahterimakan: {jumlah_aset} item.</p>';
        }
        $html .= $scope === 'single' ? '<p>Nama barang: {nama_aset}<br>ID Barang: {id_aset}<br>Nomor seri: {serial_number}<br>Kondisi: {kondisi}</p>' : ($style === 'appendix' ? '<p>Rincian barang tercantum dalam lampiran.</p>' : '<p>{daftar_aset}</p>');
        if ($style === 'pasal' || $style === 'appendix') $html .= '<h3 style="text-align:center">PASAL 2<br>KETENTUAN</h3>';
        foreach (preg_split('/\R/u', $c['terms'] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $line) $html .= '<p>'.e($line).'</p>';
        if ($style === 'pasal' || $style === 'appendix') $html .= '<h3 style="text-align:center">PASAL 3<br>PENUTUP</h3>';
        return $html.'<p>'.$t($c['closing']).'</p><table class="asetra-signature" style="width:100%"><tbody><tr><td style="text-align:center">PIHAK PENYERAH<br><br><br>{pihak_penyerah}</td><td style="text-align:center">PIHAK PENERIMA<br><br><br>{pihak_penerima}</td></tr></tbody></table>';
    }
}
