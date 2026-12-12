<?php

namespace App\Http\Controllers;

use App\Services\DuitkuClient;
use App\Services\InvoiceStore;
use App\Services\OrderStore;
use App\Services\PortfolioDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly PortfolioDataService $portfolio,
        private readonly OrderStore $orders,
        private readonly DuitkuClient $duitku,
        private readonly InvoiceStore $invoices,
    ) {}

    public function create(Request $request): View
    {
        $data = $this->portfolio->all();
        $services = $this->services($data);
        $selected = $request->query('service');

        return view('checkout.create', [
            'data' => $data,
            'services' => $services,
            'selected' => is_string($selected) && isset($services[$selected]) ? $selected : array_key_first($services),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $services = $this->services($this->portfolio->all());

        $validated = $request->validate([
            'service' => ['required', 'string', Rule::in(array_keys($services))],
            'business' => ['nullable', 'string', 'max:200'],
            'brief' => ['nullable', 'string', 'max:2000'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'agree' => ['accepted'],
        ], [
            'agree.accepted' => 'Please accept the Terms and Refund policy to continue.',
        ]);

        $service = $services[$validated['service']];

        $order = [
            'order_id' => $this->orders->newId(),
            'service' => $validated['service'],
            'product' => $service['name'],
            'amount' => (int) $service['price'],
            'currency' => 'IDR',
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'business' => $validated['business'] ?? null,
            'brief' => $validated['brief'] ?? null,
            'status' => 'pending',
            'created_at' => now()->toIso8601String(),
        ];
        $this->orders->save($order);

        try {
            $invoice = $this->duitku->createInvoice(
                $order,
                route('payment.callback'),
                route('payment.return'),
            );
        } catch (Throwable $e) {
            Log::error('Checkout: payment page could not be created', ['order' => $order['order_id'], 'error' => $e->getMessage()]);
            $this->orders->update($order['order_id'], ['status' => 'error']);

            return back()->withInput()->with('checkout_error', 'Payment is not available right now. Try again in a moment, or reach me on WhatsApp.');
        }

        $this->orders->update($order['order_id'], [
            'reference' => $invoice['reference'],
            'payment_url' => $invoice['payment_url'],
        ]);

        return redirect()->away($invoice['payment_url']);
    }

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
                $this->settleInvoice($order, $data['reference'] ?? null);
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

        return view('checkout.result', [
            'data' => $this->portfolio->all(),
            'order' => $order,
            'state' => $state,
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
            $this->settleInvoice($order, $order['reference'] ?? null);

            return $this->orders->update((string) $order['order_id'], ['status' => 'paid', 'paid_at' => now()->toIso8601String()]) ?? $order;
        }

        if ($status['status_code'] === '02') {
            return $this->orders->update((string) $order['order_id'], ['status' => 'failed']) ?? $order;
        }

        return $order;
    }

    /**
     * When the paid order belongs to a client invoice, mark that invoice paid too.
     *
     * @param  array<string, mixed>  $order
     */
    private function settleInvoice(array $order, ?string $reference): void
    {
        if (! empty($order['invoice'])) {
            $this->invoices->markPaid((string) $order['invoice'], (string) $order['order_id'], $reference);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array<string, mixed>>
     */
    private function services(array $data): array
    {
        $services = [];
        foreach ($data['services']['items'] ?? [] as $item) {
            if (! empty($item['slug']) && isset($item['price'])) {
                $services[$item['slug']] = $item;
            }
        }

        return $services;
    }
}
