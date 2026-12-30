<?php

namespace App\Models;

/**
 * Firestore-backed inbound supplier purchase order (PO) model.
 */
class Purchase extends FirestoreModel
{
    public const COLLECTION = 'purchases';
    public const PRIMARY_KEY = 'po_code';

    protected function defaults(): array
    {
        return [
            'po_code' => '',
            'sku' => '',
            'name' => '',
            'brand' => '',
            'supplier' => '',
            'buy_price' => 0.0,
            'qty' => 0,
            'total' => 0.0,
            'imei_synced' => true,
            'imei_count' => 0,
            'created_by' => '',
            'branch' => '',
            'created_at' => null,
            'updated_at' => null,
        ];
    }

    public function calculateTotal(): float
    {
        $total = (float) $this->getAttribute('total', 0);
        if ($total > 0) {
            return $total;
        }

        return (float) $this->getAttribute('buy_price', 0) * (int) $this->getAttribute('qty', 0);
    }
}
