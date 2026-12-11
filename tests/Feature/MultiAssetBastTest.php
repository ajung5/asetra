<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiAssetBastTest extends TestCase {
    use RefreshDatabase;

    private function fixture(): array {
        $owner = Opd::create(['name' => 'Unit Owner', 'address' => 'Alamat']);
        $other = Opd::create(['name' => 'Unit Other', 'address' => 'Alamat']);
        $person = fn($name, $function, $opd) => User::create([
            'name' => $name, 'email' => $name.'@example.test', 'password' => 'TestPassword123!',
            'role' => 'user', 'active' => true, 'functions' => [$function], 'opd_id' => $opd->id, 'position' => 'Staff',
        ]);
        $manager = $person('Manager', 'manager', $owner);
        $responsible = $person('Responsible', 'responsible', $owner);
        $holder = $person('Holder', 'holder', $owner);
        $outsider = $person('Outsider', 'holder', $other);
        $asset = fn($id, $opd) => Asset::create([
            'uuid' => (string) Str::uuid(), 'inventory_id' => $id, 'name' => $id, 'code' => 'K',
            'category' => 'Jaringan', 'brand' => 'Test', 'acquired_at' => '2025-01-01',
            'condition' => 'Baik', 'location' => 'Ruang', 'opd_id' => $opd->id,
        ]);
        $a = $asset('MULTI-A', $owner);
        $b = $asset('MULTI-B', $owner);
        $c = $asset('MULTI-C', $other);
        $payload = [
            'number' => 'MULTI/001', 'type' => 'handover', 'occurred_at' => '2025-02-01',
            'asset_id' => $a->id, 'asset_ids' => [$b->id], 'holder_opd_id' => $owner->id,
            'user_id' => $holder->id, 'responsible_id' => $responsible->id,
        ];
        return compact('manager', 'responsible', 'holder', 'outsider', 'a', 'b', 'c', 'payload');
    }

    public function test_holder_creates_one_document_and_manager_approves_all_then_holder_returns_all(): void {
        extract($this->fixture());
        $this->actingAs($holder)->get(route('basts.choose'))->assertOk()->assertSee('MULTI-A')->assertDontSee('MULTI-C');
        $this->get(route('basts.create', $a))->assertOk()->assertSee('MULTI-B');
        $this->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $this->assertCount(2, $doc->assetsSnapshot());
        $this->assertDatabaseCount('bast_additional_assets', 1);
        $this->get(route('basts.show', $doc))->assertOk()->assertSee('MULTI-A')->assertSee('MULTI-B');
        $this->assertStringContainsString('MULTI-B', view('basts.pdf', ['bast' => $doc])->render());
        $pdf = $this->get(route('basts.pdf', $doc))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->post(route('basts.approve', $doc), ['confirmation' => 1])->assertForbidden();
        $this->actingAs($manager)->post(route('basts.approve', $doc), ['confirmation' => 1])->assertRedirect();
        foreach ([$a, $b] as $item) {
            $this->assertEquals($holder->id, $item->fresh()->holder_id);
            $this->assertDatabaseHas('asset_histories', ['asset_id' => $item->id, 'bast_id' => $doc->id, 'event' => 'handover']);
        }
        $this->actingAs($holder)->post(route('basts.store'), array_replace($payload, [
            'number' => 'MULTI/002', 'type' => 'return', 'occurred_at' => '2025-02-02',
        ]))->assertRedirect();
        $return = Bast::where('number', 'MULTI/002')->firstOrFail();
        $this->actingAs($manager)->post(route('basts.approve', $return), ['confirmation' => 1])->assertRedirect();
        $this->assertNull($a->fresh()->holder_id);
        $this->assertNull($b->fresh()->holder_id);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-multi@example.test', 'password' => 'TestPassword123!',
            'role' => 'admin', 'active' => true, 'functions' => []]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\BastDeletion::class)->delete($admin, [$return->id], 'Uji proteksi arsip');
    }

    public function test_responsible_can_prepare_but_secondary_asset_cannot_be_reserved_twice(): void {
        extract($this->fixture());
        $this->actingAs($responsible)->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $this->post(route('basts.store'), array_replace($payload, [
            'number' => 'MULTI/002', 'asset_id' => $b->id, 'asset_ids' => [],
        ]))->assertSessionHasErrors('asset_id');
        $this->post(route('basts.cancel', $doc), ['reason' => 'Perbaiki dokumen'])->assertRedirect();
        $this->post(route('basts.store'), array_replace($payload, [
            'number' => 'MULTI/002', 'asset_id' => $b->id, 'asset_ids' => [],
        ]))->assertRedirect();
        $this->assertDatabaseCount('basts', 2);
    }

    public function test_invalid_item_cannot_partially_commit_or_grant_cross_opd_access(): void {
        extract($this->fixture());
        $this->actingAs($holder)->post(route('basts.store'), array_replace($payload, ['asset_ids' => [$c->id]]))->assertForbidden();
        $this->assertDatabaseCount('basts', 0);
        $this->assertFalse($a->fresh()->ever_bast);
        $this->actingAs($outsider)->get(route('basts.create', $a))->assertForbidden();
        $this->actingAs($holder)->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $b->update(['holder_id' => $outsider->id]);
        $this->actingAs($manager)->post(route('basts.approve', $doc), ['confirmation' => 1])->assertStatus(409);
        $this->assertNull($a->fresh()->holder_id);
        $this->assertSame('pending', $doc->fresh()->status);
        $this->assertDatabaseMissing('asset_histories', ['bast_id' => $doc->id]);
    }
}
