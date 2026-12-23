<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_it_describes_the_app_without_promising_a_price(): void
    {
        config(['app.contact_email' => null]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Move-outs and deposits')
            ->assertSee('Arrears and alerts')
            ->assertDontSee('started free')
            ->assertDontSee('mailto:');
    }

    public function test_it_shows_the_contact_address_once_configured(): void
    {
        config(['app.contact_email' => 'hello@example.com']);

        $this->get('/')->assertOk()->assertSee('mailto:hello@example.com');
    }
}
