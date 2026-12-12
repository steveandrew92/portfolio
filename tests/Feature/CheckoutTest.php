<?php

namespace Tests\Feature;

use App\Services\OrderStore;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutTest extends TestCase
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
        ]);
    }

    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'service' => 'company-profile',
            'business' => 'Coffee shop',
            'brief' => 'Menu and WhatsApp button',
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'agree' => '1',
        ], $overrides);
    }

    public function test_checkout_creates_a_duitku_invoice_and_redirects_to_it(): void
    {
        Http::fake([
            'api-sandbox.duitku.com/*' => Http::response([
                'merchantCode' => self::MERCHANT,
                'reference' => 'DS0000024ABCD',
                'paymentUrl' => 'https://sandbox.duitku.com/topup/v2/TopUpCreditCardPayment.aspx?reference=DS0000024ABCD',
                'statusCode' => '00',
                'statusMessage' => 'SUCCESS',
            ]),
        ]);

        $response = $this->post('/checkout', $this->validInput());

        $response->assertRedirect('https://sandbox.duitku.com/topup/v2/TopUpCreditCardPayment.aspx?reference=DS0000024ABCD');

        Http::assertSent(function (Request $request) {
            $timestamp = $request->header('x-duitku-timestamp')[0];

            return $request->url() === 'https://api-sandbox.duitku.com/api/merchant/createInvoice'
                && $request->header('x-duitku-merchantcode')[0] === self::MERCHANT
                && $request->header('x-duitku-signature')[0] === hash_hmac('sha256', self::MERCHANT.$timestamp, self::KEY)
                && $request['paymentAmount'] === 1000000
                && $request['productDetails'] === 'Company profile'
                && $request['callbackUrl'] === route('payment.callback')
                && $request['returnUrl'] === route('payment.return');
        });

        $files = Storage::disk('local')->files('orders');
        $this->assertCount(1, $files);
        $order = json_decode(Storage::disk('local')->get($files[0]), true);
        $this->assertSame('pending', $order['status']);
        $this->assertSame(1000000, $order['amount']);
        $this->assertSame('DS0000024ABCD', $order['reference']);
    }

    public function test_price_comes_from_the_server_not_the_form(): void
    {
        Http::fake(['*' => Http::response(['statusCode' => '00', 'paymentUrl' => 'https://sandbox.duitku.com/pay', 'reference' => 'R1'])]);

        $this->post('/checkout', $this->validInput(['amount' => 1000, 'price' => 1000]));

        Http::assertSent(fn (Request $request) => $request['paymentAmount'] === 1000000);
    }

    public function test_checkout_requires_terms_and_a_known_service(): void
    {
        Http::fake();

        $this->from('/checkout')->post('/checkout', $this->validInput(['agree' => null, 'service' => 'free-stuff']))
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['agree', 'service']);

        Http::assertNothingSent();
    }

    public function test_gateway_error_sends_the_customer_back_with_a_message(): void
    {
        Http::fake(['*' => Http::response(['Message' => 'Invalid signature'], 401)]);

        $this->from('/checkout')->post('/checkout', $this->validInput())
            ->assertRedirect('/checkout')
            ->assertSessionHas('checkout_error');
    }

    private function makeOrder(): array
    {
        $store = app(OrderStore::class);
        $order = [
            'order_id' => $store->newId(),
            'service' => 'company-profile',
            'product' => 'Company profile',
            'amount' => 1000000,
            'status' => 'pending',
        ];
        $store->save($order);

        return $order;
    }

    public function test_valid_callback_marks_the_order_paid(): void
    {
        $order = $this->makeOrder();

        $this->post('/payment/duitku/callback', [
            'merchantCode' => self::MERCHANT,
            'amount' => '1000000',
            'merchantOrderId' => $order['order_id'],
            'resultCode' => '00',
            'reference' => 'DS0000024ABCD',
            'signature' => hash_hmac('sha256', self::MERCHANT.'1000000'.$order['order_id'], self::KEY),
        ])->assertOk()->assertSee('OK');

        $saved = app(OrderStore::class)->find($order['order_id']);
        $this->assertSame('paid', $saved['status']);
    }

    public function test_callback_accepts_the_older_md5_signature(): void
    {
        $order = $this->makeOrder();

        $this->post('/payment/duitku/callback', [
            'merchantCode' => self::MERCHANT,
            'amount' => '1000000',
            'merchantOrderId' => $order['order_id'],
            'resultCode' => '00',
            'signature' => md5(self::MERCHANT.'1000000'.$order['order_id'].self::KEY),
        ])->assertOk();

        $this->assertSame('paid', app(OrderStore::class)->find($order['order_id'])['status']);
    }

    public function test_callback_with_bad_signature_or_amount_is_rejected(): void
    {
        $order = $this->makeOrder();

        $this->post('/payment/duitku/callback', [
            'merchantCode' => self::MERCHANT,
            'amount' => '1000000',
            'merchantOrderId' => $order['order_id'],
            'resultCode' => '00',
            'signature' => 'forged',
        ])->assertStatus(400);

        $this->post('/payment/duitku/callback', [
            'merchantCode' => self::MERCHANT,
            'amount' => '1000',
            'merchantOrderId' => $order['order_id'],
            'resultCode' => '00',
            'signature' => hash_hmac('sha256', self::MERCHANT.'1000'.$order['order_id'], self::KEY),
        ])->assertStatus(400);

        $this->assertSame('pending', app(OrderStore::class)->find($order['order_id'])['status']);
    }

    public function test_return_page_does_not_trust_the_url_alone(): void
    {
        $order = $this->makeOrder();
        Http::fake(['sandbox.duitku.com/*' => Http::response(['statusCode' => '01', 'amount' => '1000000'])]);

        $this->get('/payment/return?merchantOrderId='.$order['order_id'].'&resultCode=00&reference=X')
            ->assertOk()
            ->assertSee('Almost.');
    }

    public function test_return_page_confirms_with_duitku(): void
    {
        $order = $this->makeOrder();
        Http::fake(['sandbox.duitku.com/*' => Http::response(['statusCode' => '00', 'amount' => '1000000'])]);

        $this->get('/payment/return?merchantOrderId='.$order['order_id'].'&resultCode=00')
            ->assertOk()
            ->assertSee('Paid.');

        $this->assertSame('paid', app(OrderStore::class)->find($order['order_id'])['status']);
    }

    public function test_return_page_handles_unknown_orders(): void
    {
        $this->get('/payment/return?merchantOrderId=../../etc/passwd')->assertOk()->assertSee('Hmm.');
    }
}
