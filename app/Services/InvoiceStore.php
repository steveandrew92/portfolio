<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Client invoices kept as JSON files (the site has no database).
 * Files live in storage/app/private/invoices. Each invoice is reached
 * by a long random code, which is what the client's link carries.
 */
class InvoiceStore
{
    private const DIR = 'invoices';

    /**
     * @param  array{client_name:string, client_email:string, client_phone?:string|null, description:string, amount:int}  $input
     * @return array<string, mixed>
     */
    public function create(array $input): array
    {
        $invoice = [
            'code' => Str::random(24),
            'number' => 'INV-'.now('Asia/Jakarta')->format('ymd').'-'.strtoupper(Str::random(4)),
            'client_name' => $input['client_name'],
            'client_email' => $input['client_email'],
            'client_phone' => $input['client_phone'] ?? null,
            'description' => $input['description'],
            'amount' => (int) $input['amount'],
            'currency' => 'IDR',
            'status' => 'unpaid',
            'orders' => [],
            'created_at' => now()->toIso8601String(),
        ];
        $this->save($invoice);

        return $invoice;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $code): ?array
    {
        if (! $this->validCode($code)) {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($this->path($code))) {
            return null;
        }

        $data = json_decode((string) $disk->get($this->path($code)), true);

        return is_array($data) ? $data : null;
    }

    /**
     * Newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $invoices = [];
        foreach (Storage::disk('local')->files(self::DIR) as $file) {
            $data = json_decode((string) Storage::disk('local')->get($file), true);
            if (is_array($data) && isset($data['code'])) {
                $invoices[] = $data;
            }
        }

        usort($invoices, fn ($a, $b) => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return $invoices;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>|null
     */
    public function update(string $code, array $changes): ?array
    {
        $invoice = $this->find($code);
        if ($invoice === null) {
            return null;
        }

        $invoice = array_merge($invoice, $changes);
        $this->save($invoice);

        return $invoice;
    }

    public function attachOrder(string $code, string $orderId): void
    {
        $invoice = $this->find($code);
        if ($invoice !== null) {
            $this->update($code, ['orders' => array_values(array_unique([...($invoice['orders'] ?? []), $orderId]))]);
        }
    }

    /**
     * Once paid, an invoice stays paid.
     */
    public function markPaid(string $code, string $orderId, ?string $reference, ?string $voucher = null, ?int $voucherApplied = null): void
    {
        $invoice = $this->find($code);
        if ($invoice === null || $invoice['status'] === 'paid') {
            return;
        }

        $this->update($code, [
            'status' => 'paid',
            'paid_at' => now()->toIso8601String(),
            'paid_order' => $orderId,
            'reference' => $reference,
            'voucher' => $voucher,
            'voucher_applied' => $voucherApplied,
        ]);
    }

    public function validCode(string $code): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9]{24}$/', $code);
    }

    /**
     * @param  array<string, mixed>  $invoice
     */
    private function save(array $invoice): void
    {
        $invoice['updated_at'] = now()->toIso8601String();
        Storage::disk('local')->put(
            $this->path((string) $invoice['code']),
            json_encode($invoice, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ['visibility' => 'private'],
        );
    }

    private function path(string $code): string
    {
        return self::DIR.'/'.$code.'.json';
    }
}
