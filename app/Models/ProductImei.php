<?php

namespace App\Models;

/**
 * Firestore-backed 15-digit IMEI serialized inventory model.
 */
class ProductImei extends FirestoreModel
{
    public const COLLECTION = 'product_imeis';
    public const PRIMARY_KEY = 'imei';

    public const STATUSES = [
        'tersedia',
        'terjual',
        'retur',
    ];

    protected function defaults(): array
    {
        return [
            'imei' => '',
            'sku' => '',
            'product_name' => '',
            'brand' => '',
            'branch' => '',
            'status' => 'tersedia',
            'purchase_code' => '',
            'sale_code' => '',
            'created_at' => null,
            'updated_at' => null,
        ];
    }

    public function isAvailable(): bool
    {
        return $this->getAttribute('status') === 'tersedia';
    }

    public function isSold(): bool
    {
        return $this->getAttribute('status') === 'terjual';
    }

    public function isReturned(): bool
    {
        return $this->getAttribute('status') === 'retur';
    }
}
