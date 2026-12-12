<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Prepaid service vouchers kept as JSON files (the site has no database).
 *
 * A voucher is made "pending" when someone starts buying it, becomes "active"
 * once Duitku confirms the payment, and "redeemed" once it pays an invoice.
 * Files live in storage/app/private/vouchers, named by the voucher code.
 */
class VoucherStore
{
    private const DIR = 'vouchers';

    // No 0/O or 1/I/L, so codes are easy to read out and type.
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * @return array<string, array{value:int, price:int, wait_days:int}>
     */
    public function tiers(): array
    {
        return config('vouchers.tiers', []);
    }

    /**
     * @param  array{name:string, email:string, phone?:string|null}  $buyer
     * @return array<string, mixed>
     */
    public function createPending(string $tier, array $buyer, string $orderId): array
    {
        $plan = $this->tiers()[$tier];

        do {
            $code = $this->newCode();
        } while (Storage::disk('local')->exists($this->path($code)));

        $voucher = [
            'code' => $code,
            'tier' => $tier,
            'value' => (int) $plan['value'],
            'price' => (int) $plan['price'],
            'wait_days' => (int) $plan['wait_days'],
            'buyer_name' => $buyer['name'],
            'buyer_email' => $buyer['email'],
            'buyer_phone' => $buyer['phone'] ?? null,
            'status' => 'pending',
            'order_id' => $orderId,
            'created_at' => now()->toIso8601String(),
        ];
        $this->save($voucher);

        return $voucher;
    }

    /**
     * Turns a paid-for voucher on. Safe to call more than once.
     *
     * @return array<string, mixed>|null
     */
    public function activate(string $code): ?array
    {
        $voucher = $this->find($code);
        if ($voucher === null || $voucher['status'] !== 'pending') {
            return $voucher;
        }

        $paidAt = now();

        return $this->update($code, [
            'status' => 'active',
            'paid_at' => $paidAt->toIso8601String(),
            'usable_from' => $paidAt->copy()->addDays((int) $voucher['wait_days'])->toIso8601String(),
            'expires_at' => $paidAt->copy()->addMonthsNoOverflow((int) config('vouchers.valid_months', 12))->toIso8601String(),
        ]);
    }

    /**
     * Why a voucher can't be used right now, or null when it can.
     *
     * @param  array<string, mixed>|null  $voucher
     */
    public function problem(?array $voucher, ?string $forOrder = null): ?string
    {
        if ($voucher === null || $voucher['status'] === 'pending') {
            return 'That voucher code was not found. Check it and try again.';
        }
        if ($voucher['status'] === 'redeemed') {
            return 'That voucher has already been used.';
        }
        if ($voucher['status'] !== 'active') {
            return 'That voucher can no longer be used.';
        }

        $now = now();
        if ($now->lt(Carbon::parse($voucher['usable_from']))) {
            return 'That voucher can be used from '.Carbon::parse($voucher['usable_from'])->timezone('Asia/Jakarta')->format('j F Y, H:i').' WIB.';
        }
        if ($now->gte(Carbon::parse($voucher['expires_at']))) {
            return 'That voucher expired on '.Carbon::parse($voucher['expires_at'])->timezone('Asia/Jakarta')->format('j F Y').'.';
        }
        if (! empty($voucher['reserved_order']) && $voucher['reserved_order'] !== $forOrder
            && ! empty($voucher['reserved_until']) && $now->lt(Carbon::parse($voucher['reserved_until']))) {
            return 'That voucher is being used in another payment right now. Try again later.';
        }

        return null;
    }

    /**
     * Holds a voucher for a payment that is still open, so it can't pay twice.
     */
    public function reserve(string $code, string $orderId): void
    {
        $minutes = (int) config('duitku.expiry_minutes', 60) + 30;
        $this->update($code, [
            'reserved_order' => $orderId,
            'reserved_until' => now()->addMinutes($minutes)->toIso8601String(),
        ]);
    }

    /**
     * Once redeemed, a voucher stays redeemed.
     */
    public function redeem(string $code, string $invoiceCode, string $orderId): void
    {
        $voucher = $this->find($code);
        if ($voucher === null || $voucher['status'] === 'redeemed') {
            return;
        }

        $this->update($code, [
            'status' => 'redeemed',
            'redeemed_at' => now()->toIso8601String(),
            'redeemed_invoice' => $invoiceCode,
            'redeemed_order' => $orderId,
            'reserved_order' => null,
            'reserved_until' => null,
        ]);
    }

    public function normalize(string $input): string
    {
        $code = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $input));

        return strlen($code) === 14 && str_starts_with($code, 'SA')
            ? 'SA-'.substr($code, 2, 4).'-'.substr($code, 6, 4).'-'.substr($code, 10, 4)
            : '';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $code): ?array
    {
        $code = $this->normalize($code);
        if ($code === '') {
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
     * Paid-for and used vouchers, newest first. Unpaid attempts are left out.
     *
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $vouchers = [];
        foreach (Storage::disk('local')->files(self::DIR) as $file) {
            $data = json_decode((string) Storage::disk('local')->get($file), true);
            if (is_array($data) && isset($data['code']) && $data['status'] !== 'pending') {
                $vouchers[] = $data;
            }
        }

        usort($vouchers, fn ($a, $b) => strcmp((string) ($b['paid_at'] ?? ''), (string) ($a['paid_at'] ?? '')));

        return $vouchers;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>|null
     */
    private function update(string $code, array $changes): ?array
    {
        $voucher = $this->find($code);
        if ($voucher === null) {
            return null;
        }

        $voucher = array_merge($voucher, $changes);
        $this->save($voucher);

        return $voucher;
    }

    private function newCode(): string
    {
        $part = fn () => collect(range(1, 4))->map(fn () => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)])->implode('');

        return 'SA-'.$part().'-'.$part().'-'.$part();
    }

    /**
     * @param  array<string, mixed>  $voucher
     */
    private function save(array $voucher): void
    {
        $voucher['updated_at'] = now()->toIso8601String();
        Storage::disk('local')->put(
            $this->path((string) $voucher['code']),
            json_encode($voucher, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ['visibility' => 'private'],
        );
    }

    private function path(string $code): string
    {
        return self::DIR.'/'.$code.'.json';
    }
}
