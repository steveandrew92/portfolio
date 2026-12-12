<?php

namespace App\Http\Controllers;

use App\Services\DuitkuClient;
use App\Services\InvoiceStore;
use App\Services\OrderStore;
use App\Services\PortfolioDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The page a client opens from their invoice link, and the step that sends them to Duitku.
 */
class InvoicePayController extends Controller
{
    public function __construct(
        private readonly InvoiceStore $invoices,
        private readonly OrderStore $orders,
        private readonly DuitkuClient $duitku,
        private readonly PortfolioDataService $portfolio,
    ) {}

    public function show(string $code): Response
    {
        $invoice = $this->invoices->find($code);
        abort_if($invoice === null, 404);

        return response()
            ->view('invoice.show', ['data' => $this->portfolio->all(), 'invoice' => $invoice])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function pay(string $code): RedirectResponse
    {
        $invoice = $this->invoices->find($code);
        abort_if($invoice === null, 404);

        if ($invoice['status'] !== 'unpaid') {
            return redirect()->route('invoice.show', $code);
        }

        $order = [
            'order_id' => $this->orders->newId(),
            'invoice' => $invoice['code'],
            'service' => null,
            'product' => $invoice['number'].' · '.$invoice['description'],
            'amount' => (int) $invoice['amount'],
            'currency' => 'IDR',
            'name' => $invoice['client_name'],
            'email' => $invoice['client_email'],
            'phone' => $invoice['client_phone'] ?? null,
            'status' => 'pending',
            'created_at' => now()->toIso8601String(),
        ];
        $this->orders->save($order);
        $this->invoices->attachOrder($invoice['code'], $order['order_id']);

        try {
            $payment = $this->duitku->createInvoice($order, route('payment.callback'), route('payment.return'));
        } catch (Throwable $e) {
            Log::error('Invoice: payment page could not be created', ['invoice' => $invoice['number'], 'order' => $order['order_id'], 'error' => $e->getMessage()]);
            $this->orders->update($order['order_id'], ['status' => 'error']);

            return redirect()->route('invoice.show', $code)->with('pay_error', 'Payment is not available right now. Try again in a moment, or reach me on WhatsApp.');
        }

        $this->orders->update($order['order_id'], [
            'reference' => $payment['reference'],
            'payment_url' => $payment['payment_url'],
        ]);

        return redirect()->away($payment['payment_url']);
    }
}
