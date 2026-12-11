<?php

namespace Tests\Feature;

use App\Models\Bast;
use App\Services\BastPdf;
use Tests\TestCase;

class BastPdfGeometryTest extends TestCase
{
    /** Synthetic snapshot: similar text lengths to the reported cross-OPD PDF, no real personal data. */
    private function specimen(string $type, bool $long = false, ?string $accessories = null): Bast
    {
        $owner = ['id' => 1, 'name' => 'Dinas Komunikasi dan Informatika', 'address' => 'Jalan Mayjen Soetoyo Nomor 46, Subang, Jawa Barat 41211', 'phone' => 'Telepon (0260) 411318, Faksimile (0260) 411318'];
        $asset = ['opd_id' => 1, 'code' => '1.3.2.06.02.01.022', 'inventory_id' => 'DEMO-24114655', 'name' => 'HT POC Hytera', 'brand' => 'Hytera', 'model' => 'PNC 380 Pro', 'imei' => '000000000000001', 'serial' => 'TEST-001', 'acquired_at' => '2025-01-01', 'unit' => 'Unit', 'accessories' => $accessories ?? ($long ? str_repeat('Perangkat pengisi daya, kabel, baterai cadangan. ', 27) : 'Lengkap'), 'condition' => 'Baik'];
        return new Bast([
            'uuid' => '00000000-0000-4000-8000-000000000001', 'number' => 'DEMO/BAST/2026', 'type' => $type, 'occurred_at' => '2026-08-06', 'status' => 'completed',
            'snapshot' => ['approval_scheme' => 'two_party', 'asset' => $asset, 'opd' => $owner, 'holder_opd' => ['id' => 2, 'name' => 'Dinas Kesehatan'], 'responsible' => ['name' => 'Contoh Penanggung Jawab, A.P., M.Si', 'nip' => '000000000000000001', 'position' => 'Plt. Kepala Dinas'], 'user' => ['name' => 'dr. CONTOH NAMA PENGGUNA, MARS.', 'nip' => '000000000000000002', 'position' => 'Kepala Dinas Kesehatan']],
        ]);
    }

    private function renderSpecimen(string $type, bool $long = false, ?string $accessories = null, ?Bast $bast = null): array
    {
        $pdf = BastPdf::make($bast ?? $this->specimen($type, $long, $accessories));
        $dom = $pdf->getDomPDF();
        $options = $dom->getOptions();
        $this->assertEqualsWithDelta(1.0, $options->getFontHeightRatio(), 0.0001);
        foreach (array_unique([$options->getFontDir(), $options->getFontCache()]) as $directory) {
            $this->assertTrue(is_dir($directory) && is_writable($directory));
        }
        $frames = [];
        $dom->setCallbacks([['event' => 'end_frame', 'f' => static function ($frame, $canvas) use (&$frames) {
            $node = $frame->get_node();
            if ($node instanceof \DOMElement && $node->hasAttribute('data-layout')) {
                $box = $frame->get_border_box();
                $frames[$node->getAttribute('data-layout')][] = ['page' => $canvas->get_page_number(), 'x' => $box[0], 'y' => $box[1], 'w' => $box[2], 'h' => $box[3]];
            }
        }]]);
        $bytes = $pdf->output();
        $canvas = $dom->getCanvas();
        return [$bytes, $frames, $canvas->get_page_count(), $canvas->get_width(), $canvas->get_height()];
    }

    private function checkNormal(string $type): void
    {
        [$bytes, $frames, $pages, $width, $height] = $this->renderSpecimen($type);
        // Save ACTUAL engine output even when geometry assertion fails, for diagnosis.
        $dir = getenv('ASETRA_PDF_QA_DIR');
        if ($dir !== false && is_dir($dir) && is_writable($dir)) {
            file_put_contents($dir.'/'.$type.'.pdf', $bytes);
            file_put_contents($dir.'/'.$type.'-geometry.json', json_encode(['pages' => $pages, 'paper_pt' => [$width, $height], 'font_height_ratio' => 1.0, 'frames' => $frames], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        }
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertEqualsWithDelta(595.28, $width, 1.0);
        $this->assertEqualsWithDelta(841.89, $height, 1.0);
        $expectedPages = $type === 'handover' ? 2 : 1;
        $this->assertSame($expectedPages, $pages, 'Normal handover with loan terms must fit two A4 pages; return must fit one A4 page. See PDF QA output. Frames: '.json_encode(array_map(static fn ($items) => array_map(static fn ($f) => [$f['page'], round($f['x'], 1), round($f['y'], 1), round($f['h'], 1)], $items), $frames))); 
        $mm = 72 / 25.4;
        $one = function (string $id, int $page = 1) use ($frames): array {
            $this->assertArrayHasKey($id, $frames, 'Missing rendered frame: '.$id);
            $this->assertCount(1, $frames[$id], 'Frame split: '.$id);
            $this->assertSame($page, $frames[$id][0]['page'], $id);
            return $frames[$id][0];
        };
        $logo = $one('logo');
        $this->assertEqualsWithDelta(26 * $mm, $logo['x'], 3 * $mm, 'Logo x');
        $this->assertEqualsWithDelta(10.2 * $mm, $logo['y'], 3 * $mm, 'Logo y');
        $this->assertEqualsWithDelta(22.98 * $mm, $logo['w'], 1.5 * $mm, 'Logo width');
        $this->assertEqualsWithDelta(26 * $mm, $logo['h'], 1.5 * $mm, 'Logo height');
        $kop = $one('kop-text');
        $this->assertGreaterThanOrEqual(49 * $mm, $kop['x']);
        $this->assertGreaterThanOrEqual(130 * $mm, $kop['w']);
        foreach (['gov', 'agency'] as $line) {
            $this->assertLessThan(10 * $mm, $one($line)['h'], 'Diskominfo kop must not wrap: '.$line);
        }
        $title = $one('title');
        $this->assertGreaterThan(42 * $mm, $title['y']);
        $this->assertLessThan(65 * $mm, $title['y']);
        foreach (['sender-name', 'sender-nip', 'sender-position', 'recipient-name', 'recipient-nip', 'recipient-position'] as $id) {
            $this->assertEqualsWithDelta(59.5 * $mm, $one($id)['x'], 3 * $mm, $id);
        }
        foreach (['sender', 'recipient'] as $party) {
            $last = $one($party.'-row-position');
            $next = $one('after-'.$party);
            $this->assertGreaterThanOrEqual(17.0, $next['y'] - ($last['y'] + $last['h']), 'Blank line after '.$party);
        }
        for ($i = 1; $i <= 10; $i++) {
            $this->assertEqualsWithDelta(86.2 * $mm, $one('goods-'.$i)['x'], 3 * $mm, 'Goods value column '.$i);
            $this->assertEqualsWithDelta(37.7 * $mm, $one('goods-label-'.$i)['x'], 2 * $mm, 'Goods label indent '.$i);
        }
        $previousBottom = null;
        for ($i = 1; $i <= 10; $i++) {
            $row = $one('goods-row-'.$i);
            $value = $one('goods-'.$i);
            if ($previousBottom !== null) {
                $this->assertGreaterThanOrEqual($previousBottom - 1, $row['y'], 'Overlapping goods rows');
            }
            $this->assertGreaterThanOrEqual(12, $row['h'], 'Goods row height');
            $this->assertLessThanOrEqual($row['y'] + $row['h'] + 1, $value['y'] + $value['h'], 'Value must remain inside row');
            $previousBottom = $row['y'] + $row['h'];
        }
        $this->assertLessThanOrEqual(16.0, $one('goods-row-1')['h'], 'Native font metrics must reduce the normal single-line row height');
        $this->assertArrayHasKey('closing', $frames);
        $closing = $one('closing', $frames['closing'][0]['page']);
        if ($type === 'handover') {
            $previous = $one('loan-terms-heading', 1);
            $lastGoods = $one('goods-row-10');
            $this->assertGreaterThanOrEqual($lastGoods['y'] + $lastGoods['h'] - 1, $previous['y'], 'Terms must follow goods without a forced page break');
            foreach (['1', '2', '3', 'a', 'b', 'c', 'd', 'e', 'tgr'] as $clause) {
                $id = 'loan-clause-'.$clause;
                $this->assertArrayHasKey($id, $frames);
                $frame = $one($id, $frames[$id][0]['page']);
                $this->assertTrue($frame['page'] > $previous['page'] || ($frame['page'] === $previous['page'] && $frame['y'] >= $previous['y'] + $previous['h'] - 1), 'Overlapping loan clauses');
                $previous = $frame;
            }
            $this->assertTrue($closing['page'] > $previous['page'] || ($closing['page'] === $previous['page'] && $closing['y'] >= $previous['y'] + $previous['h'] - 1), 'Closing must follow terms');
        } else {
            $this->assertArrayNotHasKey('loan-terms-heading', $frames);
            $this->assertArrayNotHasKey('loan-clause-tgr', $frames);
        }
        $gap = $one('signature-space', $expectedPages);
        $this->assertGreaterThanOrEqual(23.8 * $mm, $gap['h'], 'Reserved signature space');
        $sign = $one('signatures', $expectedPages);
        $this->assertTrue($sign['page'] > $closing['page'] || ($sign['page'] === $closing['page'] && $sign['y'] >= $closing['y'] + $closing['h'] - 1), 'Signatures must follow closing');
        $this->assertLessThanOrEqual((297 - 17.85 + 1) * $mm, $sign['y'] + $sign['h'], 'Signature must remain in print area');
    }

    public function test_handover_pdf_geometry(): void { $this->checkNormal('handover'); }
    public function test_return_pdf_geometry(): void { $this->checkNormal('return'); }


    public function test_accessory_checklist_has_two_columns_in_both_documents(): void
    {
        // Five items exercise wrapping, decimal commas and an unpaired final item.
        $text = "Charger, Baterai cadangan dengan dudukan pengisi daya; Kabel 1,5 m\nBeltclip; Adaptor";
        $mm = 72 / 25.4;
        foreach (['handover', 'return'] as $type) {
            $bast = $this->specimen($type, false, $text);
            $html = view('basts.pdf', compact('bast'))->render();
            $this->assertSame(5, substr_count($html, 'class="accessory-box"'));
            $this->assertSame(1, substr_count($html, '<table class="accessory-columns">'));
            $this->assertStringContainsString('Kabel 1,5 m', $html);
            $this->assertStringContainsString('text-indent: 0;', $html);
            $this->assertStringContainsString('p { margin: 0 0 6pt; text-indent: 0; text-align: justify; line-height: 15.65pt;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
            $normalized = preg_replace('/\s+/', ' ', $html);
            $this->assertStringContainsString('.loan-clause { margin-left: 12.7mm; padding-left: 6mm; text-indent: -6mm;', $normalized);
            $this->assertStringContainsString('.loan-subclause { margin-left: 18.7mm; padding-left: 6mm; text-indent: -6mm;', $normalized);
            $this->assertStringContainsString('.goods { margin-left: 12.7mm; width: 147.3mm;', $normalized);
            $this->assertStringContainsString('.identity { margin-bottom: 18pt;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
            $this->assertStringNotContainsString('Persetujuan akun bukan', $html);
            $this->assertStringContainsString('Dokumen '.$bast->uuid, $html);
            $this->assertSame($text, $bast->snapshot['asset']['accessories']);
            [$bytes, $frames, $pages, $width, $height] = $this->renderSpecimen($type, false, $text);
            $dir = getenv('ASETRA_PDF_QA_DIR');
            if ($dir !== false && is_dir($dir) && is_writable($dir)) {
                file_put_contents($dir.'/'.$type.'-checklist.pdf', $bytes);
                file_put_contents($dir.'/'.$type.'-checklist-geometry.json', json_encode(['pages'=>$pages, 'paper_pt'=>[$width, $height], 'frames'=>$frames], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            }
            $this->assertStringStartsWith('%PDF-', $bytes);
            $this->assertEqualsWithDelta(595.28, $width, 1.0);
            $this->assertEqualsWithDelta(841.89, $height, 1.0);
            // Unlike the normal single-item fixtures, a long checklist may need continuation pages.
            $items = [];
            for ($i = 1; $i <= 5; $i++) {
                $id = 'accessory-item-'.$i;
                $this->assertArrayHasKey($id, $frames);
                $this->assertCount(1, $frames[$id]);
                $item = $items[$i] = $frames[$id][0];
                $columnX = ($i % 2 === 1 ? 86.2 : 135.6) * $mm;
                $this->assertEqualsWithDelta($columnX, $item['x'], 3 * $mm, $id.' column x');
                $this->assertLessThanOrEqual(185 * $mm + 2, $item['x'] + $item['w'], $id.' exceeds right margin');
            }
            $previous = null;
            for ($i = 1; $i <= 5; $i += 2) {
                $left = $items[$i];
                $right = $items[$i + 1] ?? null;
                $bottom = $left['y'] + $left['h'];
                if ($right !== null) {
                    $this->assertSame($left['page'], $right['page'], 'A pair must not split between pages');
                    $this->assertEqualsWithDelta($left['y'], $right['y'], 2.0, 'Paired checkboxes must align vertically');
                    $this->assertLessThanOrEqual($right['x'] + 1, $left['x'] + $left['w'], 'Columns overlap');
                    $bottom = max($bottom, $right['y'] + $right['h']);
                }
                if ($previous !== null) {
                    $this->assertTrue($left['page'] > $previous['page'] || ($left['page'] === $previous['page'] && $left['y'] >= $previous['bottom'] - 1), 'Checklist rows overlap');
                }
                $previous = ['page' => $left['page'], 'bottom' => $bottom];
            }
            $this->assertArrayNotHasKey('accessory-item-6', $frames);
            $this->assertArrayHasKey('goods-10', $frames);
            $condition = $frames['goods-10'][0];
            $this->assertTrue($condition['page'] > $previous['page'] || ($condition['page'] === $previous['page'] && $condition['y'] >= $previous['bottom'] - 1));
            $this->assertArrayHasKey('signature-space', $frames);
            $this->assertGreaterThanOrEqual(23.8 * $mm, $frames['signature-space'][0]['h']);
        }
        $empty = $this->specimen('handover', false, '-');
        $emptyHtml = view('basts.pdf', ['bast'=>$empty])->render();
        $this->assertStringNotContainsString('class="accessory-box"', $emptyHtml);
        $this->assertStringNotContainsString('<table class="accessory-columns">', $emptyHtml);
        $single = $this->specimen('handover', false, 'Lengkap');
        $singleHtml = view('basts.pdf', ['bast'=>$single])->render();
        $this->assertSame(1, substr_count($singleHtml, 'class="accessory-box"'));
        $this->assertStringNotContainsString('<table class="accessory-columns">', $singleHtml);
    }

    public function test_pdf_omits_redundant_opd_paragraph_for_both_types(): void
    {
        foreach (['handover', 'return'] as $type) {
            $bast = $this->specimen($type);
            $snapshot = $bast->snapshot;
            $this->assertNotSame($snapshot['opd']['id'], $snapshot['holder_opd']['id']);
            $html = view('basts.pdf', compact('bast'))->render();
            $this->assertStringNotContainsString('OPD pemilik barang:', $html);
            $this->assertStringNotContainsString('OPD pengguna barang:', $html);
            $this->assertStringContainsString($snapshot['opd']['name'], $html);
            $this->assertStringContainsString('data-layout="goods-10"', $html);
            $this->assertStringContainsString('data-layout="signatures"', $html);
            $this->assertSame($snapshot, $bast->snapshot);
        }
    }

    public function test_loan_terms_are_complete_and_only_present_on_handover(): void
    {
        $handover = $this->specimen('handover');
        $returned = $this->specimen('return');
        $html = view('basts.pdf', ['bast' => $handover])->render();
        $returnHtml = view('basts.pdf', ['bast' => $returned])->render();
        $this->assertStringContainsString('Dengan ketentuan sebagai berikut :', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $clauseOne = 'Barang Inventaris yang dipinjamkan tersebut merupakan Barang Milik Daerah Pemerintah Kabupaten Subang yang dipergunakan untuk menunjang pelaksanaan tugas, fungsi, dan kegiatan operasional kedinasan sesuai dengan peruntukannya.';
        $normalizedHtml = preg_replace('/\s+/', ' ', $html);
        $this->assertStringContainsString($clauseOne, $normalizedHtml);
        $this->assertStringNotContainsString('hubungan komunikasi sandi antar perangkat daerah', $normalizedHtml);
        $this->assertStringNotContainsString($clauseOne, preg_replace('/\s+/', ' ', $returnHtml));
        $this->assertStringContainsString('<strong>tidak diperbolehkan</strong>', $html);
        $this->assertStringContainsString('pemeliharaan kehilangan atas Barang Inventaris/BMD', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('Tuntutan Ganti Rugi (TGR)', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika melalui petugas Pengurus Barang.', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringNotContainsString('Dengan ketentuan sebagai berikut :', preg_replace('/[ \t\r\n\f]+/', ' ', $returnHtml));
        $this->assertStringNotContainsString('Tuntutan Ganti Rugi (TGR)', preg_replace('/[ \t\r\n\f]+/', ' ', $returnHtml));
        $this->assertStringNotContainsString('class="loan-terms"', $returnHtml);
        $previous = strpos($html, 'data-layout="goods-10"');
        $this->assertNotFalse($previous);
        foreach (['loan-terms-heading', 'loan-clause-1', 'loan-clause-2', 'loan-clause-3', 'loan-clause-a', 'loan-clause-b', 'loan-clause-c', 'loan-clause-d', 'loan-clause-e', 'loan-clause-tgr', 'closing', 'signatures'] as $id) {
            $marker = 'data-layout="'.$id.'"';
            $this->assertSame(1, substr_count($html, $marker), $id);
            $next = strpos($html, $marker);
            $this->assertGreaterThan($previous, $next, $id);
            $previous = $next;
        }
    }

    public function test_terms_heading_flows_as_a_normal_paragraph_for_standard_and_custom_presets(): void
    {
        foreach ([false, true] as $custom) {
            $bast = $this->specimen('handover');
            if ($custom) {
                $bast->snapshot = array_replace($bast->snapshot, ['draft_preset' => [
                    'content' => array_replace(\App\Services\BastPresetText::defaults('handover'), [
                        'terms' => '1. Ketentuan khusus untuk {pengguna}.',
                    ]),
                ]]);
            }
            $html = view('basts.pdf', compact('bast'))->render();
            $this->assertStringContainsString('<p data-layout="loan-terms-heading">Dengan ketentuan sebagai berikut :</p>', $html);
            $this->assertDoesNotMatchRegularExpression('/\.loan-terms\s*\{[^}]*page-break-before/s', $html);
            $this->assertDoesNotMatchRegularExpression('/\.loan-terms-heading\s*\{[^}]*page-break-(?:before|after)/s', $html);
            $this->assertMatchesRegularExpression('/\.asset-appendix\s*\{[^}]*page-break-before:\s*always/s', $html);
            [, $frames] = $this->renderSpecimen('handover', false, null, $bast);
            $goods = $frames['goods-row-10'][0];
            $heading = $frames['loan-terms-heading'][0];
            $this->assertSame($goods['page'], $heading['page']);
            $this->assertGreaterThanOrEqual($goods['y'] + $goods['h'] - 1, $heading['y']);
            $this->assertEqualsWithDelta(25 * 72 / 25.4, $heading['x'], 2.0);
        }
    }

    public function test_long_accessories_can_render_without_a_one_page_constraint(): void
    {
        [$bytes, $frames, $pages] = $this->renderSpecimen('handover', true);
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertGreaterThanOrEqual(1, $pages);
        $this->assertArrayHasKey('goods-10', $frames);
        $this->assertArrayHasKey('signatures', $frames);
    }
}
