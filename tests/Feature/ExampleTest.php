<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)->assertSee('<title>Mis Fichajes</title>', false);
    }
    public function test_title_includes_the_configured_company_name(): void
    {
        config(['branding.company_name' => 'Trademen']);

        $this->get('/')->assertSee('<title>Mis Fichajes | Trademen</title>', false);
    }
}

