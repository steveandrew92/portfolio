<?php

namespace App\Http\Controllers;

use App\Services\DuitkuClient;
use App\Services\InvoiceStore;
use App\Services\OrderStore;
use App\Services\PortfolioDataService;
use App\Services\VoucherStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The page a client opens from their invoice link, and the step that sends them to Duitku.
 * A client can apply one voucher to an invoice; any voucher value above the invoice is forfeited.
 */
class InvoicePayController extends Controller
{
    public function __construct(
        private readonly InvoiceStore $invoices,
        private readonly OrderStore $orders,
        private readonly DuitkuClient $duitku,
        private readonly PortfolioDataService $portfolio,
        private readonly VoucherStore $vouchers,
    ) {}

    public function show(Request $request, string $code): Response
    {
        $invoice = $this->invoices->find($code);
        abort_if($invoice === null, 404);

        $applied = null;
        $voucherError = null;
        if ($invoice['status'] === 'unpaid' && ($voucherCode = $request->session()->get($this->sessionKey($code)))) {
            $voucher = $this->vouchers->find((string) $voucherCode);
            $voucherError = $this->vouchers->problem($voucher);
            if ($voucherError === null) {
                $applied = ['voucher' => $voucher, ...$this->breakdown((int) $invoice['amount'], (int) $voucher['value'])];
            } else {
                $request->session()->forget($this->sessionKey($code));
            }
        }

        return response()
            ->view('invoice.show', [
                'data' => $this->portfolio->all(),
                'invoice' => $invoice,
                'applied' => $applied,
                'voucherError' => $voucherError,
                'minOnline' => (int) config('vouchers.min_online_payment', 10_000),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function applyVoucher(Request $request, string $code): RedirectResponse
    {
        $invoice = $this->invoices->find($code);
        abort_if($invoice === null, 404);

        if ($invoice['status'] !== 'unpaid') {
            return redirect()->route('invoice.show', $code);
        }

        $request->validate(['voucher_code' => ['required', 'string', 'max:30']], [
            'voucher_code.required' => 'Enter your voucher code.',
        ]);

        $voucher = $this->vouchers->find((string) $request->input('voucher_code'));
        $problem = $this->vouchers->problem($voucher);
        if ($problem !== null) {
            return redirect()->route('invoice.show', $code)->withErrors(['voucher_code' => $problem])->withInput();
        }

        $request->session()->put($this->sessionKey($code), $voucher['code']);

        return redirect()->route('invoice.show', $code);
    }

    public function removeVoucher(Request $request, string $code): RedirectResponse
    {
        $request->session()->forget($this->sessionKey($code));

        return redirect()->route('invoice.show', $code);
    }

    public function pay(Request $request, string $code): RedirectResponse
    {
        $invoice = $this->invoices->find($code);
        abort_if($invoice === null, 404);

        if ($invoice['status'] !== 'unpaid') {
            return redirect()->route('invoice.show', $code);
        }

        $orderId = $this->orders->newId();
        $amount = (int) $invoice['amount'];
        $voucher = null;
        $split = null;

        if ($voucherCode = $request->session()->get($this->sessionKey($code))) {
            $voucher = $this->vouchers->find((string) $voucherCode);
            $problem = $this->vouchers->problem($voucher);
            if ($problem !== null) {
                $request->session()->forget($this->sessionKey($code));

                return redirect()->route('invoice.show', $code)->withErrors(['voucher_code' => $problem]);
            }

            $split = $this->breakdown($amount, (int) $voucher['value']);
            if ($split['forfeit'] > 0 && ! $request->boolean('forfeit_ok')) {
                return redirect()->route('invoice.show', $code)->withErrors(['forfeit_ok' => 'Please confirm that the rest of the voucher value will be forfeited.']);
            }
            if ($split['due'] > 0 && $split['due'] < (int) config('vouchers.min_online_payment', 10_000)) {
                return redirect()->route('invoice.show', $code)->with('pay_error', 'What is left after the voucher is too small to pay online. Message me on WhatsApp and I will sort it out.');
            }
            $amount = $split['due'];
        }

        $order = array_filter([
            'order_id' => $orderId,
            'invoice' => $invoice['code'],
            'voucher_used' => $voucher['code'] ?? null,
            'voucher_applied' => $split['covered'] ?? null,
            'service' => null,
            'product' => $invoice['number'].' · '.$invoice['description'],
            'amount' => $amount,
            'currency' => 'IDR',
            'name' => $invoice['client_name'],
            'email' => $invoice['client_email'],
            'phone' => $invoice['client_phone'] ?? null,
            'status' => 'pending',
            'created_at' => now()->toIso8601String(),
        ], fn ($value) => $value !== null);
        $this->orders->save($order);
        $this->invoices->attachOrder($invoice['code'], $orderId);

        // The voucher covers the whole invoice: nothing to pay online.
        if ($voucher !== null && $amount === 0) {
            $this->orders->update($orderId, ['status' => 'paid', 'paid_at' => now()->toIso8601String()]);
            $this->vouchers->redeem($voucher['code'], $invoice['code'], $orderId);
            $this->invoices->markPaid($invoice['code'], $orderId, null, $voucher['code'], $split['covered']);
            $request->session()->forget($this->sessionKey($code));

            return redirect()->route('invoice.show', $code);
        }

        if ($voucher !== null) {
            $this->vouchers->reserve($voucher['code'], $orderId);
        }

        try {
            $payment = $this->duitku->createInvoice($order, route('payment.callback'), route('payment.return'));
        } catch (Throwable $e) {
            Log::error('Invoice: payment page could not be created', ['invoice' => $invoice['number'], 'order' => $orderId, 'error' => $e->getMessage()]);
            $this->orders->update($orderId, ['status' => 'error']);

            return redirect()->route('invoice.show', $code)->with('pay_error', 'Payment is not available right now. Try again in a moment, or reach me on WhatsApp.');
        }

        $this->orders->update($orderId, [
            'reference' => $payment['reference'],
            'payment_url' => $payment['payment_url'],
        ]);

        return redirect()->away($payment['payment_url']);
    }

    /**
     * @return array{covered:int, due:int, forfeit:int}
     */
    private function breakdown(int $amount, int $value): array
    {
        $covered = min($amount, $value);

        return ['covered' => $covered, 'due' => $amount - $covered, 'forfeit' => $value - $covered];
    }

    private function sessionKey(string $invoiceCode): string
    {
        return 'invoice_voucher.'.$invoiceCode;
    }
}
