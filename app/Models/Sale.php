<?php

namespace App\Models;

/**
 * Firestore-backed POS sales invoice model.
 */
class Sale extends FirestoreModel
{
    public const COLLECTION = 'sales';
    public const PRIMARY_KEY = 'code';

    public const PAYMENT_METHODS = [
        'Tunai / QRIS',
        'Kartu Kredit',
        'Cicilan 0%',
    ];

    public const STATUSES = [
        'Lunas',
        'Menunggu',
    ];

    protected function defaults(): array
    {
        return [
            'code' => '',
            'customer' => '',
            'sku' => '',
            'product' => '',
            'brand' => '',
            'imei' => '',
            'qty' => 1,
            'unit_price' => 0.0,
            'cashier' => '',
            'branch' => '',
            'user_nip' => '',
            'method' => 'Tunai / QRIS',
            'total' => 0.0,
            'status' => 'Lunas',
            'created_at' => null,
            'updated_at' => null,
        ];
    }

    public function isPaid(): bool
    {
        return $this->getAttribute('status') === 'Lunas';
    }

    public function isPending(): bool
    {
        return $this->getAttribute('status') === 'Menunggu';
    }

    public function units(): int
    {
        return max(1, (int) $this->getAttribute('qty', 1));
    }

    public function resolveBranch(): string
    {
        $branch = trim((string) $this->getAttribute('branch', ''));
        if ($branch !== '') {
            return $branch;
        }

        $cashier = (string) $this->getAttribute('cashier', '');
        if ($cashier !== '' && str_contains($cashier, '•')) {
            $parts = explode('•', $cashier, 2);

            return trim($parts[1] ?? '');
        }

        return '';
    }
}
