<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_default_locale(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/fr');
    }

    public function test_french_and_english_routes_are_available(): void
    {
        $this->get('/fr')->assertOk();
        $this->get('/en')->assertOk();
    }

    public function test_unknown_locale_returns_not_found(): void
    {
        $this->get('/de')->assertNotFound();
    }

    public function test_admin_requires_authentication(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }
}
