<?php

namespace Tests\Feature;

use App\Services\OrderStore;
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
