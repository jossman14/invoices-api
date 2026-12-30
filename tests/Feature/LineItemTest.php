<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;

class LineItemTest extends ApiTestCase
{
    public static function resources(): iterable
    {
        yield 'work_services' => ['work_services', ['description' => 'Revisi', 'amount' => 3, 'unit' => 'jam', 'unit_price' => 100], 'amount'];
        yield 'payment_services' => ['payment_services', ['payment' => 'Pelunasan', 'due_date' => '2026-02-01', 'invoice_portion' => 50, 'payment_amount' => 1250], 'payment_amount'];
    }

    public static function resourceNames(): iterable
    {
        yield 'work_services' => ['work_services'];
        yield 'payment_services' => ['payment_services'];
    }

    #[DataProvider('resourceNames')]
    public function test_list_returns_lines_of_existing_invoices(string $resource): void
    {
        $invoice = $this->createInvoice();
        $expected = $resource === 'work_services' ? 2 : 1;

        $this->getJson("/api/$resource")->assertOk()->assertJsonCount($expected)->assertHeader('X-Total-Count', (string) $expected);

        $this->deleteJson("/api/invoice/$invoice")->assertOk();
        $this->getJson("/api/$resource")->assertOk()->assertExactJson([]);
        $this->getJson("/api/$resource/INV-1")->assertNotFound();
    }

    #[DataProvider('resources')]
    public function test_invalid_data_is_rejected_without_touching_the_row(string $resource, array $data, string $number): void
    {
        $invoice = $this->createInvoice();
        $id = $this->postJson("/api/$resource", ['invoices_id' => $invoice, ...$data])->assertOk()->json('id');

        $this->postJson("/api/$resource", [])->assertUnprocessable()->assertJsonValidationErrors(['invoices_id', $number]);
        $this->postJson("/api/$resource", ['invoices_id' => 999, ...$data])->assertUnprocessable()->assertJsonValidationErrors('invoices_id');
        $this->putJson("/api/$resource/$id", ['invoices_id' => $invoice])->assertUnprocessable();
        $this->patchJson("/api/$resource/$id", [$number => -5])->assertUnprocessable()->assertJsonValidationErrors($number);

        $this->assertDatabaseHas($resource, ['id' => $id, $number => $data[$number]]);
    }

    #[DataProvider('resources')]
    public function test_missing_ids_return_404(string $resource, array $data, string $number): void
    {
        $invoice = $this->createInvoice();

        $this->getJson("/api/$resource/TIDAK-ADA")->assertNotFound();
        $this->putJson("/api/$resource/999", ['invoices_id' => $invoice, ...$data])->assertNotFound();
        $this->deleteJson("/api/$resource/999")->assertNotFound();
        $this->deleteJson("/api/$resource/abc")->assertStatus(405);
    }

    public function test_work_total_is_recomputed_on_store_and_patch(): void
    {
        $invoice = $this->createInvoice();

        $id = $this->postJson('/api/work_services', [
            'invoices_id' => $invoice, 'description' => 'x', 'amount' => 3, 'unit' => '', 'unit_price' => 100, 'total' => 1,
        ])->assertOk()->assertJsonPath('total', 300)->assertJsonPath('unit', '')->json('id');

        $this->patchJson("/api/work_services/$id", ['amount' => 5])->assertOk()
            ->assertJsonPath('total', 500)->assertJsonPath('description', 'x');
    }

    public function test_numbers_sent_as_form_fields_come_back_as_integers(): void
    {
        $invoice = $this->createInvoice();

        $this->post('/api/work_services', [
            'invoices_id' => (string) $invoice, 'description' => 'x', 'amount' => '3', 'unit_price' => '100',
        ], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('invoices_id', $invoice)->assertJsonPath('amount', 3)->assertJsonPath('total', 300);
    }
}
