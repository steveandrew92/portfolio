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

    public function test_home_links_each_service_to_checkout(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Book now')
            ->assertSee(route('checkout', ['service' => 'online-store']), false);
    }

    public function test_checkout_page_is_public_again(): void
    {
        $this->get('/checkout?service=online-store')
            ->assertOk()
            ->assertSee('Rp 1.000.000');
    }

    public function test_start_page_points_to_checkout_and_invoices(): void
    {
        $this->get('/start')
            ->assertOk()
            ->assertSee('Book now and pay the Rp 1.000.000 starting fee')
            ->assertSee('Got an invoice?');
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
