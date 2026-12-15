<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\BastEvidence;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class BastDocumentsReportTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = Opd::create(['name'=>'OPD Owner', 'address'=>'Alamat']);
        $other = Opd::create(['name'=>'OPD Lain', 'address'=>'Alamat']);
        $user = fn ($opd, $name, $functions, $role = 'user') => User::create(['name'=>$name, 'email'=>strtolower($name).'@example.test', 'password'=>'TestingPassword123', 'role'=>$role, 'functions'=>$functions, 'opd_id'=>$opd->id, 'active'=>true, 'position'=>'Jabatan']);
        $manager = $user($owner, 'Manager', ['manager']);
        $secondManager = $user($owner, 'Manager2', ['manager']);
        $responsible = $user($owner, 'Responsible', ['responsible']);
        $holder = $user($other, 'Holder', ['holder']);
        $outsider = $user($other, 'Outsider', ['manager']);
        $admin = $user($owner, 'Admin', [], 'admin');
        $asset = Asset::create(['uuid'=>(string) Str::uuid(), 'inventory_id'=>'DOC-1', 'name'=>'Radio', 'code'=>'K', 'category'=>'Komunikasi', 'brand'=>'Test', 'acquired_at'=>'2025-01-01', 'condition'=>'Baik', 'location'=>'Ruang', 'opd_id'=>$owner->id, 'unit'=>'Unit']);
        $data = ['asset_id'=>$asset->id,'type'=>'handover','number'=>'DOC-HANDOVER','occurred_at'=>'2025-02-01','holder_opd_id'=>$other->id,'user_id'=>$holder->id,'responsible_id'=>$responsible->id];
        $workflow = app(BastWorkflow::class);
        $bast = $workflow->create($manager, $data);
        return compact('owner','other','manager','secondManager','responsible','holder','outsider','admin','asset','data','workflow','bast');
    }

    private function pdf(): UploadedFile
    {
        // Use a structurally valid PDF so the preview can import/stamp its pages.
        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, 'Draft BAST pengujian');
        return UploadedFile::fake()->createWithContent('signed.pdf', $pdf->Output('S'));
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('photo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jH1sAAAAASUVORK5CYII='));
    }

    private function scanPdf(): UploadedFile
    {
        $image = $this->photo();
        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->Image($image->getRealPath(), 10, 10, 180, 250, 'PNG');

        return UploadedFile::fake()->createWithContent('scan.pdf', $pdf->Output('S'));
    }

    private function payload(): array
    {
        return ['signed_pdf'=>$this->pdf(), 'signature_type'=>'tte', 'confirmed'=>'1'];
    }

    public function test_upload_requires_all_approvals_and_preserves_original_bytes(): void
    {
        extract($this->fixture());
        $this->actingAs($manager)->get(route('basts.show',$bast))->assertOk()
            ->assertSee('class="bast-asset-item"', false)->assertSee('class="bast-asset-unit"', false)
            ->assertSee('ID aset DOC-1')->assertDontSee('name="signed_pdf"',false);
        $this->post(route('basts.evidence.store',$bast), $this->payload())->assertStatus(422);
        $workflow->approve($manager,$bast);
        $bast->refresh();
        $snapshot = $bast->snapshot;
        $approvals = $bast->approvals;
        $this->actingAs($outsider)->post(route('basts.evidence.store',$bast), $this->payload())->assertForbidden();
        $this->actingAs($secondManager)->get(route('basts.show',$bast))->assertOk()->assertSee('name="signed_pdf"',false)
            ->assertSee('Tanda Tangan Elektronik</option>', false)->assertDontSee('>TTE</option>', false);
        $this->post(route('basts.evidence.store',$bast), array_replace($this->payload(), ['signed_pdf'=>UploadedFile::fake()->createWithContent('wrong.pdf','not a PDF')]))->assertSessionHasErrors('signed_pdf');
        $this->assertDatabaseCount('bast_evidence',0);
        $file = $this->pdf();
        $bytes = file_get_contents($file->getRealPath());
        $this->post(route('basts.evidence.store',$bast), array_replace($this->payload(), ['signed_pdf'=>$file]))->assertRedirect(route('basts.show',$bast));
        $doc = BastEvidence::sole();
        $this->assertSame(hash('sha256',$bytes), $doc->sha256);
        $this->assertSame($bytes, base64_decode($doc->content,true));
        $this->assertSame($snapshot,$bast->fresh()->snapshot);
        $this->assertSame($approvals,$bast->fresh()->approvals);
        $this->assertSame('completed',$bast->fresh()->status);
        $this->assertSame($holder->id,$asset->fresh()->holder_id);
        $this->assertDatabaseHas('audits',['action'=>'bast.evidence.uploaded','actor_id'=>$secondManager->id]);
        $url = route('basts.evidence.download',[$bast,$doc->id]);
        $response = $this->actingAs($holder)->get($url)->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertSame($bytes,$response->getContent());
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $previewUrl = route('basts.evidence.preview', [$bast, $doc->id]);
        $this->get(route('basts.show', $bast))->assertOk()->assertSee($previewUrl);
        $preview = $this->get($previewUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('no-store', $preview->headers->get('Cache-Control'));
        $this->assertStringContainsString('inline;', $preview->headers->get('Content-Disposition'));
        $this->assertSame($bytes, $preview->getContent());
        $this->assertSame(hash('sha256', $bytes), $doc->fresh()->sha256);
        $this->actingAs($outsider)->get($previewUrl)->assertForbidden();
        $this->actingAs($outsider)->get($url)->assertForbidden();
        $this->actingAs($manager)->post(route('basts.evidence.store',$bast), $this->payload())->assertSessionHasErrors('signed_pdf');
        $this->post(route('basts.evidence.photo',$bast), ['photo'=>$this->photo()])->assertRedirect();
        $this->assertDatabaseCount('bast_evidence',2);
        $this->post(route('basts.evidence.photo',$bast), ['photo'=>$this->photo()])->assertSessionHasErrors('photo');
        $this->actingAs($admin)->delete(route('basts.destroy',$bast),['reason'=>'Koreksi data', 'confirmation'=>'HAPUS BAST','password'=>'TestingPassword123'])->assertSessionHasErrors('ids');
        $this->assertDatabaseCount('basts',1);
        $this->assertDatabaseCount('bast_evidence',2);
    }

    public function test_uploaded_draft_is_used_for_preview_and_kept_separate_from_signed_archive(): void
    {
        extract($this->fixture());
        $workflow->cancel($manager, $bast, 'Dibatalkan untuk penggantian draf');
        $create = [...$data, 'number' => 'DRAFT-UPLOAD', 'draft_source' => 'upload'];
        $this->actingAs($manager)->get(route('basts.create', $asset))->assertOk()->assertSee('Unggah draf sendiri');
        $this->post(route('basts.store'), $create)->assertSessionHasErrors('draft_pdf');
        $this->post(route('basts.store'), [
            ...$create, 'draft_pdf' => UploadedFile::fake()->createWithContent('invalid.pdf', 'Not a PDF'),
        ])->assertSessionHasErrors('draft_pdf');
        $this->assertDatabaseCount('basts', 1);
        $this->assertDatabaseCount('bast_evidence', 0);

        $file = $this->pdf();
        $bytes = file_get_contents($file->getRealPath());
        $this->post(route('basts.store'), [...$create, 'draft_pdf' => $file])->assertSessionHasNoErrors()->assertRedirect();
        $uploaded = Bast::where('number', 'DRAFT-UPLOAD')->sole();
        $draft = $uploaded->draftDocument()->firstOrFail();
        $this->assertSame('pending', $uploaded->status);
        $this->assertSame($manager->id, $draft->uploaded_by);
        $this->assertNull($uploaded->signedDocument()->first());
        $this->assertDatabaseHas('audits', ['action' => 'bast.draft.uploaded', 'actor_id' => $manager->id]);

        $pdfUrl = route('basts.pdf', $uploaded);
        $this->actingAs($outsider)->get($pdfUrl)->assertForbidden();
        $this->actingAs($holder)->get(route('basts.preview', $uploaded))->assertOk()->assertSee('Draf PDF unggahan');
        $response = $this->get($pdfUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        // The delivered preview contains the Asetra footer; archived bytes remain unchanged.
        $this->assertNotSame($bytes, $response->getContent());
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertSame($bytes, $this->get(route('basts.pdf', ['bast' => $uploaded, 'original' => 1]))->getContent());
        $this->assertSame(hash('sha256', $bytes), $draft->fresh()->sha256);
        $this->assertStringContainsString('inline;', $response->headers->get('Content-Disposition'));
        $this->get(route('basts.pdf', [$uploaded, 'download' => 1]))->assertHeader(
            'Content-Disposition', 'attachment; filename="BAST-' . $uploaded->id . '-draf.pdf"'
        );
        $this->get(route('basts.evidence.download', [$uploaded, $draft->id]))->assertNotFound();

        $workflow->approve($manager, $uploaded);
        $this->actingAs($manager)->post(route('basts.evidence.store', $uploaded), $this->payload())->assertRedirect();
        $this->assertSame('completed', $uploaded->fresh()->status);
        $this->assertSame('signed', $uploaded->signedDocument()->sole()->kind);
        $this->assertSame($holder->id, $asset->fresh()->holder_id);
        $this->assertDatabaseCount('bast_evidence', 2);
    }

    public function test_returns_reports_and_document_permissions_are_separated(): void
    {
        extract($this->fixture());
        $workflow->approve($manager,$bast);
        $return = $workflow->create($manager,array_replace($data,['type'=>'return','number'=>'DOC-RETURN','occurred_at'=>'2025-02-02']));
        $workflow->approve($manager,$return);
        $this->actingAs($manager)->post(route('basts.evidence.store',$return), array_replace($this->payload(), ['signature_type'=>'wet','signed_pdf'=>$this->scanPdf(),'photo'=>$this->photo()]))->assertRedirect();
        $this->assertNull($asset->fresh()->holder_id);
        $this->assertDatabaseCount('bast_evidence',2);
        $this->actingAs($secondManager)->get(route('basts.index'))->assertOk()->assertSee('Serah Terima')->assertSee('DOC-HANDOVER')->assertDontSee('DOC-RETURN')
            ->assertSee('data-label="Status" class="bast-status-cell"', false)
            ->assertSee('data-label="Arsip" class="bast-archive-cell"', false)
            ->assertSee('bast-cell-stack', false)->assertSee('bast-badge-label', false)
            ->assertSee('js/bast-table-layout.js', false)
            ->assertSee('class="bast-asset-first asetra-clip-two"', false)->assertDontSee('class="bast-asset-more"', false)
            ->assertSee('>Done</span>', false)->assertSee('>Not uploaded</span>', false)
            ->assertDontSee('<small class="asetra-cell-note">Persetujuan', false);
        $this->get(route('basts.returns'))->assertOk()->assertSee('DOC-RETURN')->assertDontSee('DOC-HANDOVER')->assertSee('>Uploaded</span>', false)
            ->assertSee('data-label="Status" class="bast-status-cell"', false)
            ->assertSee('data-label="Arsip" class="bast-archive-cell"', false)
            ->assertSee('bast-cell-stack', false)->assertSee('bast-badge-label', false)
            ->assertSee('js/bast-table-layout.js', false)
            ->assertSee('class="bast-asset-first asetra-clip-two"', false)->assertDontSee('class="bast-asset-more"', false)
            ->assertSee('>Done</span>', false)->assertDontSee('<small class="asetra-cell-note">Persetujuan', false);
        $this->get(route('basts.returns',['document'=>'missing']))->assertOk()->assertDontSee('DOC-RETURN');
        $this->get(route('basts.returns',['from'=>'2025-02-03']))->assertOk()->assertDontSee('DOC-RETURN');
        $csv = $this->get(route('basts.report',['type'=>'return','from'=>'2025-02-01','to'=>'2025-02-28']))->assertOk()->streamedContent();
        $this->assertStringContainsString('DOC-RETURN',$csv);
        $this->assertStringNotContainsString('DOC-HANDOVER',$csv);
        $doc = $return->signedDocument()->firstOrFail();
        $this->get(route('basts.evidence.download',[$bast,$doc->id]))->assertNotFound();
        $this->get(route('basts.evidence.preview', [$bast, $doc->id]))->assertNotFound();
        $this->get(route('basts.evidence.preview', [$return, $return->evidence()->where('kind', 'photo')->sole()->id]))->assertNotFound();
        $wetPreview = $this->get(route('basts.evidence.preview', [$return, $doc->id]))->assertOk();
        $this->assertSame(base64_decode($doc->content, true), $wetPreview->getContent());
        $this->actingAs($outsider)->get(route('basts.returns'))->assertOk()->assertDontSee('DOC-RETURN');
        $csv = $this->get(route('basts.report',['type'=>'return']))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('DOC-RETURN',$csv);
    }
}
