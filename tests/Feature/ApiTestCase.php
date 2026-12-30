<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    protected function invoicePayload(array $overrides = []): array
    {
        return [
            'customer' => 'Budi',
            'address' => 'Jl. Contoh 1',
            'invoice_number' => 'INV-1',
            'date' => '2026-01-01',
            'expire_date' => '2026-02-01',
            'description' => ['Desain', 'Instalasi'],
            'amount' => [2, 1],
            'unit' => ['pcs', 'jam'],
            'unit_price' => [1000, 500],
            'total' => [2000, 500],
            'payment' => ['DP'],
            'due_date' => ['2026-01-10'],
            'invoice_portion' => [50],
            'payment_amount' => [1250],
            ...$overrides,
        ];
    }

    protected function createInvoice(array $overrides = []): int
    {
        return $this->postJson('/api/invoice', $this->invoicePayload($overrides))->assertOk()->json('id');
    }
}
