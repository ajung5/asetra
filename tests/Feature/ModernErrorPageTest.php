<?php
namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModernErrorPageTest extends TestCase {
    public function test_browser_errors_keep_status_and_hide_internal_details(): void {
        config(['app.debug' => false]);
        Route::get('/__error-test/{code}', fn($code) => abort((int) $code, 'Internal test detail'));
        foreach ([400, 401, 402, 403, 404, 405, 409, 413, 415, 419, 429, 500, 502, 503, 504] as $code) {
            $this->get('/__error-test/'.$code)->assertStatus($code)
                ->assertSee('HTTP '.$code)->assertDontSee('Internal test detail');
        }
        $this->getJson('/__error-test/403')->assertForbidden()->assertJsonStructure(['message']);
    }
}
