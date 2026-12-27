<?php

namespace App\Console\Commands;

use App\Services\ErafoneRepository;
use Illuminate\Console\Command;
use Throwable;

class SeedFirestoreCommand extends Command
{
    protected $signature = 'erafone:seed {--force : Timpa data demo jika sudah ada}';

    protected $description = 'Isi data awal Erafone Admin (users, products, product_imeis, purchases, sales, activity_logs) ke Cloud Firestore';

    public function handle(ErafoneRepository $repository): int
    {
        if (! $repository->isConfigured()) {
            $this->error('FIREBASE_CREDENTIALS belum dikonfigurasi di .env (path JSON, isi JSON, atau Base64).');
            return self::FAILURE;
        }

        try {
            $result = $repository->seedDemoData((bool) $this->option('force'));
            $this->info($result['message']);
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Gagal seed Firestore: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
