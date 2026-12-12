<?php

namespace Tests\Feature;

use Tests\TestCase;

class PagesTest extends TestCase
{
    public function test_home_shows_services_prices_and_business_details(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Stalk the services')
            ->assertSee('From Rp 1.000.000')
            ->assertSee('Online store')
            ->assertSeeInOrder(['NIB', '3108260070329'])
            ->assertSee('+62 812-8886-0700')
            ->assertSee(route('start', ['service' => 'company-profile']), false);
    }

    public function test_policy_pages_load(): void
    {
        $this->get('/terms')->assertOk()->assertSee('What you buy at checkout');
        $this->get('/privacy')->assertOk()->assertSee('UU No. 27 Tahun 2022');
        $this->get('/refund')->assertOk()->assertSee('Before work starts');
    }

    public function test_checkout_now_sends_visitors_to_the_brief(): void
    {
        $this->get('/checkout?service=online-store')
            ->assertRedirect('/start?service=online-store');
    }

    public function test_start_page_opens_the_brief(): void
    {
        $this->get('/start?service=online-store')
            ->assertOk()
            ->assertSee('Got a project?')
            ->assertSee('data-ask-inline', false)
            ->assertDontSee('Pay with Duitku');
    }
}
