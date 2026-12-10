<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TwoPartyBastTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner=Opd::create(['name'=>'Owner OPD','address'=>'Alamat']);
        $target=Opd::create(['name'=>'Receiving OPD','address'=>'Alamat']);
        $new=fn($opd,$name,$functions)=>User::create(['name'=>$name,'email'=>strtolower($name).'@example.test','password'=>'TestingPassword123','role'=>'user','active'=>true,'functions'=>$functions,'opd_id'=>$opd->id,'position'=>'Jabatan']);
        $manager=$new($owner,'Preparer',['manager']);
        $responsible=$new($owner,'Responsible',['responsible']);
        $holder=$new($target,'Holder',['holder']);
        $other=$new($target,'OtherHolder',['holder']);
        $asset=Asset::create(['uuid'=>(string)Str::uuid(),'inventory_id'=>'TWO-1','name'=>'Radio','code'=>'K','category'=>'Komunikasi','brand'=>'Test','acquired_at'=>'2025-01-01','condition'=>'Baik','location'=>'Ruang','opd_id'=>$owner->id]);
        $data=['asset_id'=>$asset->id,'type'=>'handover','number'=>'TWO/001','occurred_at'=>'2025-02-01','holder_opd_id'=>$target->id,'user_id'=>$holder->id,'responsible_id'=>$responsible->id];
        return compact('owner','target','manager','responsible','holder','other','asset','data');
    }

    public function test_two_signers_pdf_history_modal_and_owner_unchanged(): void
    {
        extract($this->fixture());
        $this->actingAs($manager)->get(route('assets.index'))->assertOk()->assertSee('Tersedia')->assertSee('data-asset-detail',false)->assertSee('asset-detail-dialog',false);
        $this->get(route('basts.create',$asset))->assertOk()->assertDontSee('name="manager_id"',false);
        $this->post(route('basts.store'),$data)->assertRedirect();
        $b=Bast::sole();
        $this->assertTrue($b->twoParty());
        $this->assertSame(['manager'=>$manager->id],$b->signerSlots());
        $this->assertSame($manager->id,$b->snapshot['prepared_by']['id']);
        $html=view('basts.pdf',['bast'=>$b])->render();
        $this->assertStringContainsString('MENUNGGU PERSETUJUAN PENGELOLA',$html);
        $this->assertStringNotContainsString('Mengetahui/Menyetujui',$html);
        $this->assertStringNotContainsString('Preparer',$html);
        $this->assertStringNotContainsString('Penanggung Jawab Aset', $html);
        $this->assertStringNotContainsString('Pengguna Aset', $html);
        $this->assertStringContainsString('height: 24mm',$html);
        $this->assertStringContainsString('size: A4 portrait; margin: 25mm 25mm 17.85mm 25mm;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString("font-family: 'AsetraArial', Arial, Helvetica, sans-serif;", $html);
        $this->assertStringContainsString('font-size: 12pt;', $html);
        $this->assertStringContainsString('class="letterhead-rule-primary"', $html);
        $this->assertStringNotContainsString('Persetujuan akun bukan', $html);
        $this->assertStringContainsString('.goods { margin-left: 12.7mm; width: 147.3mm;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('p { margin: 0 0 1.5pt; text-indent: 12.7mm;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('.title { font-size: 12pt; font-weight: bold;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString(public_path('images/subang.png'), $html);
        $this->assertStringContainsString('class="letterhead-rule-secondary"', $html);
        $this->assertStringContainsString('border-top: 2.25pt solid #111', $html);
        $this->assertStringContainsString('border-top: .75pt solid #111', $html);
        $this->assertStringContainsString('class="goods-key"', $html);
        $this->assertStringNotContainsString('<table class="identity"', $html);
        $this->assertStringNotContainsString('<table class="goods"', $html);
        $this->assertStringContainsString('@page :first { margin-top: 10.2mm; }', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('.gov { font-size: 16pt;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('.agency { font-size: 18.5pt;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('.addr { font-size: 12pt;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('.letterhead-text { margin-left: 25mm;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('width: 22.98mm; height: 26mm;', preg_replace('/[ \t\r\n\f]+/', ' ', $html));
        $this->assertStringContainsString('NOMOR: TWO/001', $html);
        $this->assertMatchesRegularExpression('~<td>Yang Menerima,</td>\s*<td>Yang Menyerahkan,</td>~', $html);
        $this->assertMatchesRegularExpression('~<span class="name">Holder</span>.*?<span class="name">Responsible</span>~s', $html);
        if (is_readable(storage_path('app/private/asetra-fonts/Arial.ttf')) && is_readable(storage_path('app/private/asetra-fonts/Arial-Bold.ttf'))) {
            $this->assertStringContainsString('@font-face', $html);
            $this->assertStringContainsString('Arial-Bold.ttf', $html);
        }
        $this->actingAs($responsible)->post(route('basts.approve',$b),['confirmation'=>1])->assertForbidden();
        $this->actingAs($holder)->post(route('basts.approve',$b),['confirmation'=>1])->assertForbidden();
        $this->assertNull($asset->fresh()->holder_id);
        $this->actingAs($manager)->post(route('basts.approve',$b),['confirmation'=>1])->assertRedirect();
        $this->assertSame('completed',$b->fresh()->status);
        $this->assertSame($owner->id,$asset->fresh()->opd_id);
        $this->assertSame($holder->id,$asset->fresh()->holder_id);
        $this->assertSame($target->id,$asset->fresh()->holderOpdId());
        $this->actingAs($manager)->get(route('assets.index'))->assertOk()->assertSee('Digunakan');
        $this->get(route('assets.show',['asset'=>$asset,'modal'=>1]))->assertOk()->assertSee('Riwayat pengguna aset')->assertSee('TWO/001')->assertSee('Receiving OPD')
            ->assertSee('class="asset-usage-history"', false)
            ->assertSee('<time datetime="2025-02-01">01-02-2025</time>', false);
        $this->get(route('assets.show', $asset))->assertOk()->assertSee('class="asset-usage-history"', false)
            ->assertSee('<time datetime="2025-02-01">01-02-2025</time>', false);
        $this->actingAs($other)->get(route('assets.show',['asset'=>$asset,'modal'=>1]))->assertForbidden();
        $this->get(route('assets.show',['asset'=>$asset,'modal'=>1,'fragment'=>1]))->assertForbidden();
        $workflow=app(BastWorkflow::class);
        $returned=$workflow->create($responsible,array_replace($data,['type'=>'return','number'=>'TWO/002','occurred_at'=>'2025-02-02']));
        $workflow->approve($manager,$returned);
        $returnHtml = view('basts.pdf', ['bast' => $returned->fresh()])->render();
        $this->assertStringContainsString('PENGEMBALIAN BARANG INVENTARIS', $returnHtml);
        $this->assertMatchesRegularExpression('~<td>Yang Menerima,</td>\s*<td>Yang Menyerahkan,</td>~', $returnHtml);
        $this->assertStringNotContainsString('Penanggung Jawab Aset', $returnHtml);
        $this->assertStringNotContainsString('Pengguna Aset', $returnHtml);
        $this->assertMatchesRegularExpression('~<span class="name">Responsible</span>.*?<span class="name">Holder</span>~s', $returnHtml);
        $this->assertStringContainsString('class="letterhead-rule-primary"', $returnHtml);
        $this->assertStringNotContainsString('Persetujuan akun bukan', $returnHtml);
        $this->assertStringContainsString('.goods { margin-left: 12.7mm; width: 147.3mm;', preg_replace('/[ \t\r\n\f]+/', ' ', $returnHtml));
        $this->assertStringContainsString('p { margin: 0 0 1.5pt; text-indent: 12.7mm;', preg_replace('/[ \t\r\n\f]+/', ' ', $returnHtml));
        $this->assertStringContainsString('.title { font-size: 12pt; font-weight: bold;', preg_replace('/[ \t\r\n\f]+/', ' ', $returnHtml));
        $this->assertStringContainsString(public_path('images/subang.png'), $returnHtml);
        $this->assertStringContainsString('class="letterhead-rule-secondary"', $returnHtml);
        $this->assertStringContainsString('size: A4 portrait; margin: 25mm 25mm 17.85mm 25mm;', preg_replace('/[ \t\r\n\f]+/', ' ', $returnHtml));
        $this->assertStringContainsString('@page :first { margin-top: 10.2mm; }', preg_replace('/[ \t\r\n\f]+/', ' ', $returnHtml));
        $this->assertStringContainsString('.agency { font-size: 18.5pt;', preg_replace('/[ \t\r\n\f]+/', ' ', $returnHtml));
        $this->assertStringContainsString('NOMOR: TWO/002', $returnHtml);
        $pdf = $this->actingAs($manager)->get(route('basts.pdf', $returned))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertNull($asset->fresh()->holder_id);
        $holder->update(['name'=>'Renamed']);
        $this->actingAs($manager)->get(route('assets.show',$asset))->assertOk()->assertSeeInOrder(['TWO/002','TWO/001'])->assertSee('Holder');
        $this->actingAs($holder)->get(route('assets.show',['asset'=>$asset,'modal'=>1]))->assertForbidden();
    }


    public function test_subang_crest_is_original_png(): void
    {
        $path = public_path('images/subang.png');
        $this->assertFileExists($path);
        $info = getimagesize($path);
        $this->assertSame([461, 521, IMAGETYPE_PNG], array_slice($info, 0, 3));
        $this->assertSame('474f0089e5cf4537b976bd8c2ce0776fffa62a9c20d735e2d7fdbd5fc67f0909', hash_file('sha256', $path));
    }

    public function test_pdf_creates_missing_font_directories(): void
    {
        extract($this->fixture());
        $bast = app(BastWorkflow::class)->create($manager, $data);
        $base = storage_path('framework/testing/asetra-pdf-'.Str::uuid());
        $fontDir = $base.'/fonts';
        $fontCache = $base.'/cache';
        $originalOptions = config('dompdf.options');
        config(['dompdf.options.font_dir' => $fontDir, 'dompdf.options.font_cache' => $fontCache]);
        try {
            $this->assertDirectoryDoesNotExist($fontDir);
            $this->assertDirectoryDoesNotExist($fontCache);
            $pdf = $this->actingAs($manager)->get(route('basts.pdf', $bast))->assertOk();
            $this->assertStringStartsWith('%PDF', $pdf->getContent());
            $this->assertDirectoryExists($fontDir);
            $this->assertDirectoryExists($fontCache);
            if (is_readable(storage_path('app/private/asetra-fonts/Arial.ttf')) && is_readable(storage_path('app/private/asetra-fonts/Arial-Bold.ttf'))) {
                $this->assertNotEmpty(glob($fontDir.'/asetraarial_normal_*.ufm'));
                $this->assertNotEmpty(glob($fontDir.'/asetraarial_bold_*.ufm'));
            }
        } finally {
            config(['dompdf.options' => $originalOptions]);
            \Illuminate\Support\Facades\File::deleteDirectory($base);
        }
    }

    public function test_legacy_pending_requires_manager_and_retains_three_signature_pdf(): void
    {
        extract($this->fixture());
        $workflow=app(BastWorkflow::class);
        $b=$workflow->create($manager,$data);
        // Simulate a row written by the pre-v1.5.1 workflow without converting existing rows.
        $snapshot=$b->snapshot;
        unset($snapshot['approval_scheme'],$snapshot['approval_mode'],$snapshot['prepared_by']);
        $snapshot['manager']=$manager->only(['id','name','nip','position']);
        $b->update(['snapshot'=>$snapshot]);
        $this->assertFalse($b->fresh()->twoParty());
        $html=view('basts.pdf',['bast'=>$b->fresh()])->render();
        $this->assertStringContainsString('MENUNGGU PERSETUJUAN PENGELOLA',$html);
        $this->assertStringContainsString('<td>Mengetahui/Menyetujui,</td>', $html);
        $this->assertStringNotContainsString('Penanggung Jawab Aset', $html);
        $this->assertStringNotContainsString('Pengguna Aset', $html);
        $this->assertNull($asset->fresh()->holder_id);
        $workflow->approve($manager,$b);
        $this->assertSame('completed',$b->fresh()->status);
        $this->assertSame($holder->id,$asset->fresh()->holder_id);
    }

    public function test_same_person_cannot_sign_both_slots_and_wrong_opd_is_forbidden(): void
    {
        extract($this->fixture());
        $responsible->update(['functions'=>['responsible','holder']]);
        $this->actingAs($manager)->post(route('basts.store'),array_replace($data,['holder_opd_id'=>$owner->id,'user_id'=>$responsible->id]))->assertStatus(422);
        $this->actingAs($other)->post(route('basts.store'),$data)->assertForbidden();
        $this->assertDatabaseCount('basts',0);
    }
}
