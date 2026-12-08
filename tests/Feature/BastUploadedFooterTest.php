<?php

namespace Tests\Feature;

use App\Models\Bast;
use App\Services\BastUploadedFooter;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Tests\TestCase;

class BastUploadedFooterTest extends TestCase
{
    public function test_uploaded_multi_page_draft_is_stamped_on_a_copy_with_original_preserved(): void
    {
        $original = new \FPDF('P', 'mm', 'A4');
        $original->AddPage();
        $original->SetFont('Arial', '', 12);
        $original->Cell(0, 10, 'Draft BAST Serah Terima');
        $original->AddPage('L');
        $original->Cell(0, 10, 'Draft BA Pengembalian');
        $bytes = $original->Output('S');
        $sha = hash('sha256', $bytes);

        $bast = new Bast();
        $bast->uuid = (string) Str::uuid();
        $stamped = BastUploadedFooter::render($bast, $bytes);

        $this->assertStringStartsWith('%PDF-', $stamped);
        $this->assertNotSame($bytes, $stamped);
        $this->assertSame($sha, hash('sha256', $bytes));
        $reader = new Fpdi();
        $this->assertSame(2, $reader->setSourceFile(StreamReader::createByString($stamped)));
    }
}
