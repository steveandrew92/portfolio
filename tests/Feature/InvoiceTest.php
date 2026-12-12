<?php

namespace Tests\Feature;

use App\Services\InvoiceStore;
use App\Services\OrderStore;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    private const MERCHANT = 'DS00000';

    private const KEY = 'test-api-key';

    private const PASSWORD = 'correct horse battery';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config([
            'duitku.merchant_code' => self::MERCHANT,
            'duitku.api_key' => self::KEY,
            'duitku.sandbox' => true,
            'admin.password' => self::PASSWORD,
        ]);
    }

    private function asAdmin(): static
    {
        return $this->withSession(['admin' => true]);
    }

    private function makeInvoice(int $amount = 2500000): array
    {
        return app(InvoiceStore::class)->create([
            'client_name' => 'Rina Wijaya',
            'client_email' => 'rina@example.com',
            'client_phone' => '08123456789',
            'description' => 'Company profile website, payment 1 of 2',
            'amount' => $amount,
        ]);
    }

    private function fakeDuitku(): void
    {
        Http::fake([
            'api-sandbox.duitku.com/*' => Http::response([
                'merchantCode' => self::MERCHANT,
                'reference' => 'DS0000024INV1',
                'paymentUrl' => 'https://sandbox.duitku.com/pay/DS0000024INV1',
                'statusCode' => '00',
                'statusMessage' => 'SUCCESS',
            ]),
        ]);
    }

    public function test_admin_is_off_without_a_password(): void
    {
        config(['admin.password' => null]);

        $this->get('/admin/login')->assertNotFound();
        $this->withSession(['admin' => true])->get('/admin/invoices')->assertNotFound();
    }

    public function test_admin_pages_need_sign_in(): void
    {
        $this->get('/admin/invoices')->assertRedirect('/admin/login');
        $this->post('/admin/invoices', [])->assertRedirect('/admin/login');
    }

    public function test_wrong_password_is_refused(): void
    {
        $this->post('/admin/login', ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->get('/admin/invoices')->assertRedirect('/admin/login');
    }

    public function test_right_password_signs_in(): void
    {
        $this->post('/admin/login', ['password' => self::PASSWORD])->assertRedirect('/admin/invoices');
        $this->get('/admin/invoices')->assertOk()->assertSee('New invoice')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_admin_creates_an_invoice_and_gets_its_link(): void
    {
        $this->asAdmin()->post('/admin/invoices', [
            'client_name' => 'Rina Wijaya',
            'client_email' => 'rina@example.com',
            'description' => 'Landing page',
            'amount' => '3750000',
        ])->assertRedirect('/admin/invoices');

        $invoices = app(InvoiceStore::class)->all();
        $this->assertCount(1, $invoices);
        $this->assertSame(3750000, $invoices[0]['amount']);
        $this->assertSame('unpaid', $invoices[0]['status']);

        $this->asAdmin()->withSession(['created' => $invoices[0]['code']])->get('/admin/invoices')
            ->assertOk()
            ->assertSee(route('invoice.show', $invoices[0]['code']))
            ->assertSee('Rp 3.750.000');
    }

    public function test_invoice_needs_valid_fields(): void
    {
        $this->asAdmin()->post('/admin/invoices', [
            'client_name' => '',
            'client_email' => 'not-an-email',
            'description' => '',
            'amount' => '500',
        ])->assertSessionHasErrors(['client_name', 'client_email', 'description', 'amount']);

        $this->assertCount(0, app(InvoiceStore::class)->all());
    }

    public function test_client_sees_the_invoice(): void
    {
        $invoice = $this->makeInvoice();

        $this->get('/pay/'.$invoice['code'])
            ->assertOk()
            ->assertSee($invoice['number'])
            ->assertSee('Rp 2.500.000')
            ->assertSee('Pay Rp 2.500.000')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_unknown_invoice_codes_are_not_found(): void
    {
        $this->get('/pay/AAAAAAAAAAAAAAAAAAAAAAAA')->assertNotFound();
        $this->get('/pay/short')->assertNotFound();
    }

    public function test_paying_creates_a_duitku_payment_for_the_invoice_amount(): void
    {
        $invoice = $this->makeInvoice();
        $this->fakeDuitku();

        $this->post('/pay/'.$invoice['code'])->assertRedirect('https://sandbox.duitku.com/pay/DS0000024INV1');

        Http::assertSent(fn (Request $request) => $request['paymentAmount'] === 2500000
            && $request['email'] === 'rina@example.com'
            && str_contains($request['productDetails'], $invoice['number']));

        $stored = app(InvoiceStore::class)->find($invoice['code']);
        $this->assertCount(1, $stored['orders']);
        $order = app(OrderStore::class)->find($stored['orders'][0]);
        $this->assertSame($invoice['code'], $order['invoice']);
        $this->assertSame(2500000, $order['amount']);
    }

    public function test_gateway_errors_go_back_to_the_invoice(): void
    {
        $invoice = $this->makeInvoice();
        Http::fake(['api-sandbox.duitku.com/*' => Http::response(['statusCode' => '-100', 'statusMessage' => 'Error'], 400)]);

        $this->post('/pay/'.$invoice['code'])
            ->assertRedirect('/pay/'.$invoice['code'])
            ->assertSessionHas('pay_error');
    }

    public function test_callback_marks_the_invoice_paid(): void
    {
        $invoice = $this->makeInvoice();
        $this->fakeDuitku();
        $this->post('/pay/'.$invoice['code']);
        $orderId = app(InvoiceStore::class)->find($invoice['code'])['orders'][0];

        $this->post('/payment/duitku/callback', [
            'merchantCode' => self::MERCHANT,
            'amount' => '2500000',
            'merchantOrderId' => $orderId,
            'resultCode' => '00',
            'reference' => 'DS0000024INV1',
            'signature' => hash_hmac('sha256', self::MERCHANT.'2500000'.$orderId, self::KEY),
        ])->assertOk();

        $paid = app(InvoiceStore::class)->find($invoice['code']);
        $this->assertSame('paid', $paid['status']);
        $this->assertSame($orderId, $paid['paid_order']);

        $this->get('/pay/'.$invoice['code'])->assertOk()->assertSee('Paid.')->assertDontSee('Pay Rp');
    }

    public function test_return_page_settles_the_invoice_when_duitku_confirms(): void
    {
        $invoice = $this->makeInvoice();
        $this->fakeDuitku();
        $this->post('/pay/'.$invoice['code']);
        $orderId = app(InvoiceStore::class)->find($invoice['code'])['orders'][0];

        Http::fake(['sandbox.duitku.com/*' => Http::response(['statusCode' => '00', 'amount' => '2500000'])]);
        $this->get('/payment/return?merchantOrderId='.$orderId.'&resultCode=00')->assertOk()->assertSee('Paid.');

        $this->assertSame('paid', app(InvoiceStore::class)->find($invoice['code'])['status']);
    }

    public function test_paid_or_cancelled_invoices_do_not_take_payment(): void
    {
        $paid = $this->makeInvoice();
        app(InvoiceStore::class)->update($paid['code'], ['status' => 'paid']);
        $cancelled = $this->makeInvoice();
        Http::fake();

        $this->post('/pay/'.$paid['code'])->assertRedirect('/pay/'.$paid['code']);
        $this->asAdmin()->post('/admin/invoices/'.$cancelled['code'].'/cancel')->assertRedirect('/admin/invoices');

        $this->assertSame('cancelled', app(InvoiceStore::class)->find($cancelled['code'])['status']);
        $this->post('/pay/'.$cancelled['code'])->assertRedirect('/pay/'.$cancelled['code']);
        Http::assertSentCount(0);
    }
}
