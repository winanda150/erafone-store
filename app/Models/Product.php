<?php

namespace App\Models;

/**
 * Firestore-backed smartphone SKU and stock model.
 */
class Product extends FirestoreModel
{
    public const COLLECTION = 'products';
    public const PRIMARY_KEY = 'sku';

    public const BRANDS = [
        'Apple',
        'Samsung',
        'OPPO',
        'Xiaomi',
        'vivo',
    ];

    protected function defaults(): array
    {
        return [
            'sku' => '',
            'name' => '',
            'brand' => '',
            'supplier' => '',
            'buy_price' => 0.0,
            'sell_price' => 0.0,
            'stock' => 0,
            'imei_synced' => true,
            'created_at' => null,
            'updated_at' => null,
        ];
    }

    public function isLowStock(int $threshold = 10): bool
    {
        $stock = (int) $this->getAttribute('stock', 0);

        return $stock > 0 && $stock < $threshold;
    }

    public function isOutOfStock(): bool
    {
        return (int) $this->getAttribute('stock', 0) <= 0;
    }

    public function stockStatus(): string
    {
        $stock = (int) $this->getAttribute('stock', 0);
        if ($stock <= 0) {
            return 'Habis';
        }
        if ($stock < 10) {
            return 'Menipis';
        }

        return 'Tersedia';
    }

    public function inventoryValue(): float
    {
        return (float) $this->getAttribute('buy_price', 0) * (int) $this->getAttribute('stock', 0);
    }

    public function resolvedSellPrice(): float
    {
        $sellPrice = (float) $this->getAttribute('sell_price', 0);

        return $sellPrice > 0 ? $sellPrice : (float) $this->getAttribute('buy_price', 0);
    }

    public function isImeiSynced(): bool
    {
        return (bool) $this->getAttribute('imei_synced', true);
    }

    public function withWatchFlag(bool $isWatch): self
    {
        $copy = clone $this;
        $copy->setAttribute('is_watch', $isWatch);

        return $copy;
    }
}
