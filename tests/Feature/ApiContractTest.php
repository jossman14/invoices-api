<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mengunci perilaku API lama yang harus tetap ada: jalur, kode 200 dan bentuk respons.
 */
class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    private const INVOICE_KEYS = [
        'id', 'customer', 'address', 'invoice_number', 'date', 'expire_date',
        'note', 'signature', 'created_at', 'updated_at',
    ];

    private const WORK_KEYS = [
        'id', 'invoices_id', 'description', 'amount', 'unit', 'unit_price', 'total',
        'created_at', 'updated_at', 'deleted_at',
    ];

    private const PAYMENT_KEYS = [
        'id', 'invoices_id', 'payment', 'due_date', 'invoice_portion', 'payment_amount',
        'created_at', 'updated_at', 'deleted_at',
    ];

    private function createInvoice(string $number = 'INV-1'): int
    {
        return $this->postJson('/api/invoice', [
            'customer' => 'Budi',
            'address' => 'Jl. Contoh 1',
            'invoice_number' => $number,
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
        ])->assertOk()->assertJsonStructure(self::INVOICE_KEYS)->json('id');
    }

    public function test_invoice_list_is_a_bare_array_with_lines(): void
    {
        $this->createInvoice();

        $this->getJson('/api/invoice')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonStructure([[...self::INVOICE_KEYS, 'deleted_at',
                'work_services' => [self::WORK_KEYS],
                'payment_services' => [self::PAYMENT_KEYS],
            ]])
            ->assertJsonPath('0.work_services.1.total', 500);
    }

    public function test_invoice_show_returns_invoice_with_lines(): void
    {
        $id = $this->createInvoice();

        $this->getJson("/api/invoice/$id")
            ->assertOk()
            ->assertJsonPath('invoice_number', 'INV-1')
            ->assertJsonPath('note', '')
            ->assertJsonPath('signature', '')
            ->assertJsonCount(2, 'work_services')
            ->assertJsonStructure(['payment_services']);
    }

    public function test_invoice_delete_keeps_the_response_body(): void
    {
        $id = $this->createInvoice();

        $this->deleteJson("/api/invoice/$id")->assertOk()->assertExactJson(['msg' => 'succes delete', 'callback' => 1]);
        $this->getJson('/api/invoice')->assertOk()->assertExactJson([]);
    }

    public function test_invoice_status_store_list_and_show(): void
    {
        $id = $this->createInvoice();

        $this->postJson('/api/invoice_status', [
            'invoices_id' => $id, 'paid' => 100, 'unpaid' => 2400, 'payment_method' => 1, 'status' => 2,
        ])->assertOk()->assertJsonStructure(['id', 'invoices_id', 'paid', 'unpaid', 'payment_method', 'status']);

        $expected = [
            'complete_data' => [[
                'invoice_number' => 'INV-1', 'customer' => 'Budi',
                'last_payment_method' => 'Bank Transfer', 'last_status' => 'Dawn Payment',
            ]],
            'recap_data' => [[
                'invoice_number' => 'INV-1', 'customer' => 'Budi', 'total_paid' => 100, 'total_unpaid' => 2400,
            ]],
        ];

        $this->getJson('/api/invoice_status')->assertOk()->assertExactJson($expected);
        $this->getJson("/api/invoice_status/$id")->assertOk()->assertExactJson($expected);
    }

    public function test_line_show_is_looked_up_by_invoice_number(): void
    {
        $this->createInvoice();

        $this->getJson('/api/work_services/INV-1')->assertOk()
            ->assertJsonStructure(self::WORK_KEYS)->assertJsonPath('description', 'Desain');
        $this->getJson('/api/payment_services/INV-1')->assertOk()
            ->assertJsonStructure(self::PAYMENT_KEYS)->assertJsonPath('payment', 'DP');
    }

    public function test_line_store_update_and_delete(): void
    {
        $id = $this->createInvoice();

        $work = ['invoices_id' => $id, 'description' => 'Revisi', 'amount' => 3, 'unit' => 'jam', 'unit_price' => 100, 'total' => 300];
        $workId = $this->postJson('/api/work_services', $work)->assertOk()->assertJsonPath('total', 300)->json('id');
        $this->putJson("/api/work_services/$workId", [...$work, 'description' => 'Revisi 2'])
            ->assertOk()->assertJsonPath('description', 'Revisi 2');
        $this->deleteJson("/api/work_services/$workId")->assertOk()->assertExactJson(['msg' => 'succes delete', 'callback' => 1]);

        $payment = ['invoices_id' => $id, 'payment' => 'Pelunasan', 'due_date' => '2026-02-01', 'invoice_portion' => 50, 'payment_amount' => 1250];
        $paymentId = $this->postJson('/api/payment_services', $payment)->assertOk()->assertJsonPath('payment_amount', 1250)->json('id');
        $this->putJson("/api/payment_services/$paymentId", [...$payment, 'payment' => 'Lunas'])
            ->assertOk()->assertJsonPath('payment', 'Lunas');
        $this->deleteJson("/api/payment_services/$paymentId")->assertOk()->assertExactJson(['msg' => 'succes delete', 'callback' => 1]);
    }
}
