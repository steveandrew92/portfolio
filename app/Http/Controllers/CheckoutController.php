<?php

namespace App\Http\Controllers;

use App\Services\DuitkuClient;
use App\Services\InvoiceStore;
use App\Services\OrderStore;
use App\Services\PortfolioDataService;
use App\Services\VoucherStore;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly PortfolioDataService $portfolio,
        private readonly OrderStore $orders,
        private readonly DuitkuClient $duitku,
        private readonly InvoiceStore $invoices,
        private readonly VoucherStore $vouchers,
    ) {}

    /**
     * Server-to-server notification from Duitku.
     */
    public function callback(Request $request): Response
    {
        $data = $request->only(['merchantCode', 'amount', 'merchantOrderId', 'signature', 'resultCode', 'reference', 'paymentCode']);

        if (! $this->duitku->isConfigured() || ! $this->duitku->verifyCallback($data)) {
            Log::warning('Duitku callback rejected: bad signature', ['order' => $data['merchantOrderId'] ?? null]);

            return response('Bad signature', 400);
        }

        $orderId = (string) $data['merchantOrderId'];
        $order = $this->orders->find($orderId);

        if ($order === null) {
            return response('Unknown order', 404);
        }

        if ((int) $data['amount'] !== (int) $order['amount']) {
            Log::warning('Duitku callback rejected: amount mismatch', ['order' => $orderId]);

            return response('Amount mismatch', 400);
        }

        // Once paid, an order stays paid.
        if (($order['status'] ?? null) !== 'paid') {
            $paid = ($data['resultCode'] ?? null) === '00';
            $this->orders->update($orderId, array_filter([
                'status' => $paid ? 'paid' : 'failed',
                'reference' => $data['reference'] ?? null,
                'payment_code' => $data['paymentCode'] ?? null,
                'paid_at' => $paid ? now()->toIso8601String() : null,
            ], fn ($value) => $value !== null));

            if ($paid) {
                $this->settle($order, $data['reference'] ?? null);
            }
        }

        return response('OK', 200);
    }

    /**
     * Where Duitku sends the customer back after the payment page.
     */
    public function result(Request $request): View
    {
        $orderId = (string) $request->query('merchantOrderId', '');
        $order = $this->orders->find($orderId);

        if ($order !== null && ($order['status'] ?? null) === 'pending' && $this->duitku->isConfigured()) {
            $order = $this->refreshStatus($order);
        }

        $state = match (true) {
            $order === null => 'unknown',
            $order['status'] === 'paid' => 'paid',
            $order['status'] === 'failed' => 'failed',
            $request->query('resultCode') === '02' => 'cancelled',
            default => 'pending',
        };

        // A bought voucher's code is shown only in the browser that bought it.
        $voucher = null;
        if ($order !== null && ! empty($order['voucher_issued'])
            && in_array($order['order_id'], (array) $request->session()->get('voucher_orders', []), true)) {
            $voucher = $this->vouchers->find((string) $order['voucher_issued']);
        }

        return view('checkout.result', [
            'data' => $this->portfolio->all(),
            'order' => $order,
            'state' => $state,
            'voucher' => $voucher,
        ]);
    }

    /**
     * @param  array<string, mixed>  $order
     * @return array<string, mixed>
     */
    private function refreshStatus(array $order): array
    {
        try {
            $status = $this->duitku->transactionStatus((string) $order['order_id']);
        } catch (Throwable $e) {
            Log::info('Duitku status check failed', ['order' => $order['order_id'], 'error' => $e->getMessage()]);

            return $order;
        }

        if ($status['status_code'] === '00' && ($status['amount'] === null || $status['amount'] === (int) $order['amount'])) {
            $this->settle($order, $order['reference'] ?? null);

            return $this->orders->update((string) $order['order_id'], ['status' => 'paid', 'paid_at' => now()->toIso8601String()]) ?? $order;
        }

        if ($status['status_code'] === '02') {
            return $this->orders->update((string) $order['order_id'], ['status' => 'failed']) ?? $order;
        }

        return $order;
    }

    /**
     * What a confirmed payment unlocks: a bought voucher, or a paid invoice
     * (and the voucher used on it).
     *
     * @param  array<string, mixed>  $order
     */
    private function settle(array $order, ?string $reference): void
    {
        $orderId = (string) $order['order_id'];

        if (! empty($order['voucher_issued'])) {
            $this->vouchers->activate((string) $order['voucher_issued']);
        }

        if (! empty($order['invoice'])) {
            if (! empty($order['voucher_used'])) {
                $this->vouchers->redeem((string) $order['voucher_used'], (string) $order['invoice'], $orderId);
            }
            $this->invoices->markPaid((string) $order['invoice'], $orderId, $reference, $order['voucher_used'] ?? null, isset($order['voucher_applied']) ? (int) $order['voucher_applied'] : null);
        }
    }
}
