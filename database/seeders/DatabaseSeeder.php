<?php

namespace Database\Seeders;

use App\Models\Invoices;
use App\Models\InvoiceStatus;
use App\Models\PaymentServices;
use App\Models\WorkServices;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Data contoh untuk pengembangan lokal. */
    public function run(): void
    {
        Invoices::factory()->count(20)
            ->has(WorkServices::factory(), 'workServices')
            ->has(PaymentServices::factory(), 'paymentServices')
            ->has(InvoiceStatus::factory(), 'statuses')
            ->create();
    }
}
