<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorDisclosureTest extends TestCase
{
    public function test_application_errors_do_not_expose_exception_details_when_debug_is_disabled(): void
    {
        config(['app.debug' => false]);
        Route::get('/error-disclosure-test', function (): void {
            throw new RuntimeException('informacao-interna-sensivel');
        });

        $this->get('/error-disclosure-test')
            ->assertStatus(500)
            ->assertDontSee('informacao-interna-sensivel')
            ->assertDontSee('RuntimeException');
    }
}
