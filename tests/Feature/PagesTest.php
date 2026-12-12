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

    public function test_home_has_under_the_hood_then_the_cases(): void
    {
        $html = $this->get('/')->assertOk()
            ->assertSeeInOrder(['Stalk the services', 'Under the hood', 'Payments', 'Back office', 'Messages that go out on their own', 'Stalk the cases', 'Featured', 'GritMind Race', 'Built for', 'logo-gritmind.webp', 'logo-everglow.webp'])
            ->assertSee('Afraid a customer pays and the order never finds out?')
            ->assertSee('https://blizanac.id', false)
            ->assertDontSee('/checkout', false)
            ->assertDontSee('pay the starting fee')
            ->getContent();

        $this->assertSame(1, substr_count($html, 'id="cases"'));
        $this->assertSame(1, substr_count($html, 'id="vouchers"'));
    }

    public function test_policy_pages_load(): void
    {
        $this->get('/terms')->assertOk()->assertSee('Quotes and invoices')->assertSee('forfeited');
        $this->get('/privacy')->assertOk()->assertSee('UU No. 27 Tahun 2022');
        $this->get('/refund')->assertOk()->assertSee('Before work starts')->assertSee('Vouchers are not refundable');
    }

    public function test_home_has_no_deposit_booking_but_offers_vouchers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Book now')
            ->assertSee('Get a quote')
            ->assertSee('Rp 9.700.000')
            ->assertSee(route('vouchers'), false);
    }

    public function test_old_checkout_link_goes_to_vouchers(): void
    {
        $this->get('/checkout?service=online-store')->assertRedirect('/vouchers');
    }

    public function test_start_page_points_to_invoices_and_vouchers(): void
    {
        $this->get('/start')
            ->assertOk()
            ->assertDontSee('starting fee')
            ->assertSee('Got an invoice?')
            ->assertSee('Buy a service voucher');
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
