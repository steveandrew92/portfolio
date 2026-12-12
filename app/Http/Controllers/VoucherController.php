<?php

namespace App\Http\Controllers;

use App\Services\DuitkuClient;
use App\Services\OrderStore;
use App\Services\PortfolioDataService;
use App\Services\VoucherStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Prepaid service vouchers: the public page where they are bought.
 */
class VoucherController extends Controller
{
    public function __construct(
        private readonly PortfolioDataService $portfolio,
        private readonly OrderStore $orders,
        private readonly VoucherStore $vouchers,
        private readonly DuitkuClient $duitku,
    ) {}

    public function create(Request $request): View
    {
        $tiers = $this->vouchers->tiers();
        $selected = $request->query('voucher');

        return view('vouchers.create', [
            'data' => $this->portfolio->all(),
            'tiers' => $tiers,
            'selected' => is_string($selected) && isset($tiers[$selected]) ? $selected : array_key_first($tiers),
            'validMonths' => (int) config('vouchers.valid_months', 12),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tiers = $this->vouchers->tiers();

        $validated = $request->validate([
            'voucher' => ['required', 'string', Rule::in(array_keys($tiers))],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'agree' => ['accepted'],
        ], [
            'agree.accepted' => 'Please accept the Terms and Refund policy to continue.',
        ]);

        $tier = $tiers[$validated['voucher']];
        $orderId = $this->orders->newId();
        $voucher = $this->vouchers->createPending($validated['voucher'], [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ], $orderId);

        $order = [
            'order_id' => $orderId,
            'voucher_issued' => $voucher['code'],
            'service' => null,
            'product' => 'Service voucher worth Rp '.number_format($tier['value'], 0, ',', '.'),
            'amount' => (int) $tier['price'],
            'currency' => 'IDR',
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'status' => 'pending',
            'created_at' => now()->toIso8601String(),
        ];
        $this->orders->save($order);

        // Only the browser that bought the voucher is shown its code.
        $request->session()->push('voucher_orders', $orderId);

        try {
            $payment = $this->duitku->createInvoice($order, route('payment.callback'), route('payment.return'));
        } catch (Throwable $e) {
            Log::error('Voucher: payment page could not be created', ['order' => $orderId, 'error' => $e->getMessage()]);
            $this->orders->update($orderId, ['status' => 'error']);

            return back()->withInput()->with('voucher_error', 'Payment is not available right now. Try again in a moment, or reach me on WhatsApp.');
        }

        $this->orders->update($orderId, [
            'reference' => $payment['reference'],
            'payment_url' => $payment['payment_url'],
        ]);

        return redirect()->away($payment['payment_url']);
    }
}
