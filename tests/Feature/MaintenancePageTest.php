<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MaintenancePageTest extends TestCase
{
    public function test_503_responses_use_the_custom_maintenance_page(): void
    {
        Route::get('/_maintenance-check', fn () => abort(503));

        $this->get('/_maintenance-check')
            ->assertStatus(503)
            ->assertSee("Sedang dalam pemeliharaan", false)
            ->assertSee('data:image/png;base64,', false);
    }
}
