<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Duitku POP (createInvoice) client.
 *
 * Docs: https://docs.duitku.com/pop/en/
 */
class DuitkuClient
{
    public function isConfigured(): bool
    {
        return filled(config('duitku.merchant_code')) && filled(config('duitku.api_key'));
    }

    public function isSandbox(): bool
    {
        return filter_var(config('duitku.sandbox'), FILTER_VALIDATE_BOOL);
    }

    /**
     * Create a payment page for an order.
     *
     * @param  array{order_id:string, amount:int, product:string, email:string, name:string, phone?:string|null}  $order
     * @return array{reference:string, payment_url:string}
     */
    public function createInvoice(array $order, string $callbackUrl, string $returnUrl): array
    {
        $this->assertConfigured();

        $merchantCode = (string) config('duitku.merchant_code');
        $timestamp = (string) round(microtime(true) * 1000);

        $payload = array_filter([
            'paymentAmount' => $order['amount'],
            'merchantOrderId' => $order['order_id'],
            'productDetails' => mb_substr($order['product'], 0, 255),
            'email' => $order['email'],
            'phoneNumber' => $order['phone'] ?? null,
            'customerVaName' => mb_substr($order['name'], 0, 20),
            'customerDetail' => [
                'firstName' => mb_substr($order['name'], 0, 50),
                'email' => $order['email'],
                'phoneNumber' => $order['phone'] ?? null,
            ],
            'itemDetails' => [[
                'name' => mb_substr($order['product'], 0, 50),
                'price' => $order['amount'],
                'quantity' => 1,
            ]],
            'callbackUrl' => $callbackUrl,
            'returnUrl' => $returnUrl,
            'expiryPeriod' => (int) config('duitku.expiry_minutes', 60),
        ], fn ($value) => $value !== null);

        $response = Http::acceptJson()
            ->timeout(30)
            ->withHeaders([
                'x-duitku-signature' => hash_hmac('sha256', $merchantCode.$timestamp, (string) config('duitku.api_key')),
                'x-duitku-timestamp' => $timestamp,
                'x-duitku-merchantcode' => $merchantCode,
            ])
            ->post($this->endpoint('create_invoice'), $payload);

        $body = $response->json() ?? [];

        if (! $response->successful() || ($body['statusCode'] ?? null) !== '00' || empty($body['paymentUrl'])) {
            throw new RuntimeException('Duitku createInvoice failed: HTTP '.$response->status().' '.($body['statusMessage'] ?? $body['Message'] ?? 'no message'));
        }

        return [
            'reference' => (string) ($body['reference'] ?? ''),
            'payment_url' => (string) $body['paymentUrl'],
        ];
    }

    /**
     * Check the signature Duitku sends with a callback.
     *
     * Current docs: HMAC-SHA256(merchantCode + amount + merchantOrderId, apiKey).
     * Older integrations: MD5(merchantCode + amount + merchantOrderId + apiKey).
     *
     * @param  array<string, mixed>  $data
     */
    public function verifyCallback(array $data): bool
    {
        $this->assertConfigured();

        $merchantCode = (string) ($data['merchantCode'] ?? '');
        $amount = (string) ($data['amount'] ?? '');
        $orderId = (string) ($data['merchantOrderId'] ?? '');
        $signature = strtolower((string) ($data['signature'] ?? ''));
        $apiKey = (string) config('duitku.api_key');

        if ($signature === '' || ! hash_equals((string) config('duitku.merchant_code'), $merchantCode)) {
            return false;
        }

        $expected = [
            hash_hmac('sha256', $merchantCode.$amount.$orderId, $apiKey),
            md5($merchantCode.$amount.$orderId.$apiKey),
        ];

        foreach ($expected as $candidate) {
            if (hash_equals($candidate, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ask Duitku for the current status of an order.
     *
     * @return array{status_code:string, amount:int|null, reference:string|null}
     */
    public function transactionStatus(string $orderId): array
    {
        $this->assertConfigured();

        $merchantCode = (string) config('duitku.merchant_code');
        $apiKey = (string) config('duitku.api_key');

        // The docs list HMAC-SHA256(merchantCode + merchantOrderId, apiKey);
        // older accounts use MD5(merchantCode + merchantOrderId + apiKey). Try both.
        $signatures = [
            hash_hmac('sha256', $merchantCode.$orderId, $apiKey),
            md5($merchantCode.$orderId.$apiKey),
        ];

        $body = [];
        $status = 0;
        foreach ($signatures as $signature) {
            $response = Http::acceptJson()->timeout(30)->post($this->endpoint('transaction_status'), [
                'merchantCode' => $merchantCode,
                'merchantOrderId' => $orderId,
                'signature' => $signature,
            ]);
            $status = $response->status();
            $body = $response->json() ?? [];
            if ($response->successful() && isset($body['statusCode'])) {
                break;
            }
            $body = [];
        }

        if (! isset($body['statusCode'])) {
            throw new RuntimeException('Duitku transactionStatus failed: HTTP '.$status);
        }

        return [
            'status_code' => (string) $body['statusCode'],
            'amount' => isset($body['amount']) ? (int) $body['amount'] : null,
            'reference' => $body['reference'] ?? null,
        ];
    }

    private function endpoint(string $name): string
    {
        $env = $this->isSandbox() ? 'sandbox' : 'production';

        return (string) config("duitku.endpoints.{$env}.{$name}");
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Duitku is not configured. Set DUITKU_MERCHANT_CODE and DUITKU_API_KEY in .env.');
        }
    }
}
