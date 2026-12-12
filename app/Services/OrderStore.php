<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Orders kept as JSON files (the site has no database).
 * Files live in storage/app/private/orders, outside the public folder.
 */
class OrderStore
{
    private const DIR = 'orders';

    public function newId(): string
    {
        return 'SA'.now('Asia/Jakarta')->format('ymdHis').strtoupper(Str::random(4));
    }

    /**
     * @param  array<string, mixed>  $order
     */
    public function save(array $order): void
    {
        $order['updated_at'] = now()->toIso8601String();
        Storage::disk('local')->put($this->path((string) $order['order_id']), json_encode($order, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ['visibility' => 'private']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $orderId): ?array
    {
        if (! $this->validId($orderId)) {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($this->path($orderId))) {
            return null;
        }

        $data = json_decode((string) $disk->get($this->path($orderId)), true);

        return is_array($data) ? $data : null;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>|null
     */
    public function update(string $orderId, array $changes): ?array
    {
        $order = $this->find($orderId);
        if ($order === null) {
            return null;
        }

        $order = array_merge($order, $changes);
        $this->save($order);

        return $order;
    }

    public function validId(string $orderId): bool
    {
        return (bool) preg_match('/^SA\d{12}[A-Z0-9]{4}$/', $orderId);
    }

    private function path(string $orderId): string
    {
        return self::DIR.'/'.$orderId.'.json';
    }
}
