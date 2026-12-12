<?php

namespace App\Http\Controllers;

use App\Services\InvoiceStore;
use App\Services\PortfolioDataService;
use App\Services\VoucherStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Stevent's own page for billing clients: make an invoice, get a link, see what is paid.
 */
class AdminInvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceStore $invoices,
        private readonly PortfolioDataService $portfolio,
        private readonly VoucherStore $vouchers,
    ) {}

    public function loginForm(Request $request): View|RedirectResponse
    {
        abort_if(blank(config('admin.password')), 404);

        if ($request->session()->get('admin') === true) {
            return redirect()->route('admin.invoices');
        }

        return view('admin.login', ['data' => $this->portfolio->all()]);
    }

    public function login(Request $request): RedirectResponse
    {
        $password = (string) config('admin.password');
        abort_if($password === '', 404);

        $given = (string) $request->input('password', '');

        if (! hash_equals($password, $given)) {
            Log::warning('Admin sign-in failed', ['ip' => $request->ip()]);

            return back()->withErrors(['password' => 'That password is not right.']);
        }

        $request->session()->regenerate();
        $request->session()->put('admin', true);

        return redirect()->route('admin.invoices');
    }

    public function vouchers(): View
    {
        return view('admin.vouchers', [
            'data' => $this->portfolio->all(),
            'vouchers' => $this->vouchers->all(),
            'invoices' => collect($this->invoices->all())->keyBy('code')->all(),
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('admin');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function index(): View
    {
        return view('admin.invoices', [
            'data' => $this->portfolio->all(),
            'invoices' => $this->invoices->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'client_name' => ['required', 'string', 'max:100'],
            'client_email' => ['required', 'email:rfc', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:10000', 'max:1000000000'],
        ], [
            'amount.min' => 'The amount must be at least Rp 10.000.',
        ]);

        $invoice = $this->invoices->create([
            'client_name' => trim($input['client_name']),
            'client_email' => trim($input['client_email']),
            'client_phone' => filled($input['client_phone'] ?? null) ? trim($input['client_phone']) : null,
            'description' => trim($input['description']),
            'amount' => (int) $input['amount'],
        ]);

        return redirect()->route('admin.invoices')->with('created', $invoice['code']);
    }

    public function cancel(string $code): RedirectResponse
    {
        $invoice = $this->invoices->find($code);
        abort_if($invoice === null, 404);

        if ($invoice['status'] === 'unpaid') {
            $this->invoices->update($code, ['status' => 'cancelled', 'cancelled_at' => now()->toIso8601String()]);
        }

        return redirect()->route('admin.invoices');
    }
}
