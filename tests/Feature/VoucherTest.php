<?php

namespace Tests\Feature;

use App\Services\InvoiceStore;
use App\Services\VoucherStore;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    private const MERCHANT = 'DS00000';

    private const KEY = 'test-api-key';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config([
            'duitku.merchant_code' => self::MERCHANT,
            'duitku.api_key' => self::KEY,
            'duitku.sandbox' => true,
            'admin.password' => 'secret pass',
        ]);
    }

    private function fakeDuitku(): void
    {
        Http::fake([
            'api-sandbox.duitku.com/*' => Http::response([
                'merchantCode' => self::MERCHANT,
                'reference' => 'DS0000024VCH1',
                'paymentUrl' => 'https://sandbox.duitku.com/pay/DS0000024VCH1',
                'statusCode' => '00',
                'statusMessage' => 'SUCCESS',
            ]),
        ]);
    }

    private function buyInput(array $overrides = []): array
    {
        return array_merge([
            'voucher' => '5m',
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'agree' => '1',
        ], $overrides);
    }

    private function duitkuCallback(string $orderId, int $amount, string $result = '00'): void
    {
        $this->post('/payment/duitku/callback', [
            'merchantCode' => self::MERCHANT,
            'amount' => (string) $amount,
            'merchantOrderId' => $orderId,
            'resultCode' => $result,
            'reference' => 'DS0000024VCH1',
            'signature' => hash_hmac('sha256', self::MERCHANT.$amount.$orderId, self::KEY),
        ])->assertOk();
    }

    /**
     * A paid-for voucher, already past its waiting days.
     */
    private function activeVoucher(string $tier = '5m'): array
    {
        $store = app(VoucherStore::class);
        $voucher = $store->createPending($tier, ['name' => 'Budi', 'email' => 'budi@example.com'], 'SA000000000000TEST');
        $this->travel(-30)->days();
        $store->activate($voucher['code']);
        $this->travelBack();

        return $store->find($voucher['code']);
    }

    private function makeInvoice(int $amount): array
    {
        return app(InvoiceStore::class)->create([
            'client_name' => 'Rina Wijaya',
            'client_email' => 'rina@example.com',
            'description' => 'Online store, payment 1 of 2',
            'amount' => $amount,
        ]);
    }

    public function test_vouchers_page_shows_the_three_vouchers(): void
    {
        $this->get('/vouchers')
            ->assertOk()
            ->assertSee('Worth Rp 1.000.000')
            ->assertSee('Rp 950.000')
            ->assertSee('Rp 4.850.000')
            ->assertSee('Rp 9.700.000')
            ->assertSee('usable from 14 days after purchase')
            ->assertSee('forfeited')
            ->assertSee('Pay with Duitku');
    }

    public function test_buying_a_voucher_charges_its_price_through_duitku(): void
    {
        $this->fakeDuitku();

        $this->post('/vouchers', $this->buyInput(['amount' => 1000]))
            ->assertRedirect('https://sandbox.duitku.com/pay/DS0000024VCH1');

        Http::assertSent(fn (Request $request) => $request['paymentAmount'] === 4850000
            && $request['productDetails'] === 'Service voucher worth Rp 5.000.000');

        $order = json_decode(Storage::disk('local')->get(Storage::disk('local')->files('orders')[0]), true);
        $voucher = app(VoucherStore::class)->find($order['voucher_issued']);
        $this->assertSame('pending', $voucher['status']);
        $this->assertSame(5000000, $voucher['value']);
    }

    public function test_voucher_purchase_needs_terms_and_a_known_voucher(): void
    {
        Http::fake();

        $this->from('/vouchers')->post('/vouchers', $this->buyInput(['agree' => null, 'voucher' => '100m']))
            ->assertRedirect('/vouchers')
            ->assertSessionHasErrors(['agree', 'voucher']);

        Http::assertNothingSent();
        $this->assertSame([], Storage::disk('local')->files('vouchers'));
    }

    public function test_paid_voucher_becomes_active_and_its_code_shows_only_to_the_buyer(): void
    {
        $this->fakeDuitku();
        $this->post('/vouchers', $this->buyInput(['voucher' => '1m']));
        $order = json_decode(Storage::disk('local')->get(Storage::disk('local')->files('orders')[0]), true);

        $this->duitkuCallback($order['order_id'], 950000);

        $voucher = app(VoucherStore::class)->find($order['voucher_issued']);
        $this->assertSame('active', $voucher['status']);
        $this->assertEqualsWithDelta(now()->addDays(3)->timestamp, strtotime($voucher['usable_from']), 5);
        $this->assertEqualsWithDelta(now()->addMonthsNoOverflow(12)->timestamp, strtotime($voucher['expires_at']), 5);

        // Same browser (session kept from the purchase): the code is shown.
        $this->get('/payment/return?merchantOrderId='.$order['order_id'].'&resultCode=00')
            ->assertOk()
            ->assertSee($voucher['code']);

        // Anyone else who guesses the order id: no code.
        $this->flushSession();
        $this->get('/payment/return?merchantOrderId='.$order['order_id'].'&resultCode=00')
            ->assertOk()
            ->assertDontSee($voucher['code']);
    }

    public function test_unpaid_voucher_cannot_be_used(): void
    {
        $voucher = app(VoucherStore::class)->createPending('1m', ['name' => 'Budi', 'email' => 'budi@example.com'], 'SA000000000000TEST');
        $invoice = $this->makeInvoice(2000000);

        $this->post("/pay/{$invoice['code']}/voucher", ['voucher_code' => $voucher['code']])
            ->assertSessionHasErrors('voucher_code');
    }

    public function test_voucher_waits_its_days_and_expires(): void
    {
        $store = app(VoucherStore::class);
        $voucher = $store->createPending('10m', ['name' => 'Budi', 'email' => 'budi@example.com'], 'SA000000000000TEST');
        $store->activate($voucher['code']);
        $invoice = $this->makeInvoice(12000000);

        $this->post("/pay/{$invoice['code']}/voucher", ['voucher_code' => $voucher['code']])
            ->assertSessionHasErrors(['voucher_code' => 'That voucher can be used from '.now()->addDays(14)->timezone('Asia/Jakarta')->format('j F Y, H:i').' WIB.']);

        $this->travel(13)->months();
        $this->post("/pay/{$invoice['code']}/voucher", ['voucher_code' => $voucher['code']])
            ->assertSessionHasErrors('voucher_code');
    }

    public function test_smaller_voucher_leaves_the_rest_to_pay_online(): void
    {
        $this->fakeDuitku();
        $voucher = $this->activeVoucher('1m');
        $invoice = $this->makeInvoice(2500000);

        // Codes are accepted without dashes and in lower case.
        $this->post("/pay/{$invoice['code']}/voucher", ['voucher_code' => strtolower(str_replace('-', '', $voucher['code']))])
            ->assertRedirect("/pay/{$invoice['code']}");

        $this->get("/pay/{$invoice['code']}")
            ->assertOk()
            ->assertSee('You pay now')
            ->assertSee('Pay Rp 1.500.000')
            ->assertDontSee('will be forfeited');

        $this->post("/pay/{$invoice['code']}")->assertRedirect('https://sandbox.duitku.com/pay/DS0000024VCH1');
        Http::assertSent(fn (Request $request) => $request['paymentAmount'] === 1500000);

        $orderId = app(InvoiceStore::class)->find($invoice['code'])['orders'][0];
        $this->assertSame('active', app(VoucherStore::class)->find($voucher['code'])['status']);

        $this->duitkuCallback($orderId, 1500000);

        $paid = app(InvoiceStore::class)->find($invoice['code']);
        $this->assertSame('paid', $paid['status']);
        $this->assertSame($voucher['code'], $paid['voucher']);
        $this->assertSame(1000000, $paid['voucher_applied']);
        $this->assertSame('redeemed', app(VoucherStore::class)->find($voucher['code'])['status']);
    }

    public function test_bigger_voucher_needs_the_forfeit_confirmed_and_pays_in_full(): void
    {
        Http::fake();
        $voucher = $this->activeVoucher('5m');
        $invoice = $this->makeInvoice(3000000);

        $this->post("/pay/{$invoice['code']}/voucher", ['voucher_code' => $voucher['code']]);

        $this->get("/pay/{$invoice['code']}")
            ->assertOk()
            ->assertSee('Rp 2.000.000')
            ->assertSee('will be forfeited')
            ->assertSee('Pay with voucher');

        $this->post("/pay/{$invoice['code']}")->assertSessionHasErrors('forfeit_ok');
        $this->assertSame('unpaid', app(InvoiceStore::class)->find($invoice['code'])['status']);

        $this->post("/pay/{$invoice['code']}", ['forfeit_ok' => '1'])->assertRedirect("/pay/{$invoice['code']}");

        Http::assertNothingSent();
        $paid = app(InvoiceStore::class)->find($invoice['code']);
        $this->assertSame('paid', $paid['status']);
        $this->assertSame(3000000, $paid['voucher_applied']);
        $this->assertSame('redeemed', app(VoucherStore::class)->find($voucher['code'])['status']);

        $this->get("/pay/{$invoice['code']}")->assertSee('Paid with voucher');
    }

    public function test_a_used_voucher_cannot_pay_again(): void
    {
        $voucher = $this->activeVoucher('1m');
        $first = $this->makeInvoice(1000000);
        $second = $this->makeInvoice(1000000);

        $this->post("/pay/{$first['code']}/voucher", ['voucher_code' => $voucher['code']]);
        $this->post("/pay/{$first['code']}");
        $this->assertSame('paid', app(InvoiceStore::class)->find($first['code'])['status']);

        $this->post("/pay/{$second['code']}/voucher", ['voucher_code' => $voucher['code']])
            ->assertSessionHasErrors(['voucher_code' => 'That voucher has already been used.']);
    }

    public function test_voucher_held_by_an_open_payment_cannot_be_used_elsewhere(): void
    {
        $this->fakeDuitku();
        $voucher = $this->activeVoucher('1m');
        $first = $this->makeInvoice(2000000);
        $second = $this->makeInvoice(2000000);

        $this->post("/pay/{$first['code']}/voucher", ['voucher_code' => $voucher['code']]);
        $this->post("/pay/{$first['code']}");

        $this->post("/pay/{$second['code']}/voucher", ['voucher_code' => $voucher['code']])
            ->assertSessionHasErrors('voucher_code');

        // Once the hold runs out, the voucher can be used again.
        $this->travel(3)->hours();
        $this->post("/pay/{$second['code']}/voucher", ['voucher_code' => $voucher['code']])
            ->assertSessionHasNoErrors();
    }

    public function test_tiny_remainder_is_not_sent_to_duitku(): void
    {
        Http::fake();
        $voucher = $this->activeVoucher('1m');
        $invoice = $this->makeInvoice(1005000);

        $this->post("/pay/{$invoice['code']}/voucher", ['voucher_code' => $voucher['code']]);
        $this->post("/pay/{$invoice['code']}")->assertSessionHas('pay_error');

        Http::assertNothingSent();
        $this->assertSame('active', app(VoucherStore::class)->find($voucher['code'])['status']);
    }

    public function test_admin_sees_sold_vouchers(): void
    {
        $voucher = $this->activeVoucher('10m');
        app(VoucherStore::class)->createPending('1m', ['name' => 'Unpaid Person', 'email' => 'x@example.com'], 'SA000000000000TES2');

        $this->get('/admin/vouchers')->assertRedirect('/admin/login');

        $this->withSession(['admin' => true])->get('/admin/vouchers')
            ->assertOk()
            ->assertSee($voucher['code'])
            ->assertSee('Rp 10.000.000')
            ->assertSee('Unused')
            ->assertDontSee('Unpaid Person');
    }
}
