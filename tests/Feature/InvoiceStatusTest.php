<?php

namespace Tests\Feature;

use App\Models\InvoiceStatus;

class InvoiceStatusTest extends ApiTestCase
{
    private function statusPayload(int $invoiceId, array $overrides = []): array
    {
        return ['invoices_id' => $invoiceId, 'paid' => 100, 'unpaid' => 900, 'payment_method' => 0, 'status' => 1, ...$overrides];
    }

    public function test_update_and_delete(): void
    {
        $invoice = $this->createInvoice();
        $id = $this->postJson('/api/invoice_status', $this->statusPayload($invoice))->assertOk()->json('id');

        $this->putJson("/api/invoice_status/$id", $this->statusPayload($invoice, ['paid' => 1000, 'unpaid' => 0, 'status' => 0]))
            ->assertOk()->assertJsonPath('paid', 1000);
        $this->patchJson("/api/invoice_status/$id", ['payment_method' => 1])->assertOk()->assertJsonPath('paid', 1000);
        $this->deleteJson("/api/invoice_status/$id")->assertOk()->assertExactJson(['msg' => 'succes delete', 'callback' => 1]);
        $this->assertSame(0, InvoiceStatus::count());
    }

    public function test_store_rejects_invalid_data(): void
    {
        $this->postJson('/api/invoice_status', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['invoices_id', 'paid', 'unpaid', 'payment_method', 'status']);
        $this->postJson('/api/invoice_status', $this->statusPayload(999, ['paid' => -1, 'payment_method' => 2, 'status' => 4]))
            ->assertUnprocessable()->assertJsonValidationErrors(['invoices_id', 'paid', 'payment_method', 'status']);
    }

    public function test_missing_ids_return_404(): void
    {
        $invoice = $this->createInvoice();

        $this->getJson('/api/invoice_status/999')->assertNotFound();
        $this->putJson('/api/invoice_status/999', $this->statusPayload($invoice))->assertNotFound();
        $this->deleteJson('/api/invoice_status/999')->assertNotFound();
    }

    public function test_last_status_comes_from_the_latest_record_only(): void
    {
        $invoice = $this->createInvoice();
        $this->postJson('/api/invoice_status', $this->statusPayload($invoice))->assertOk();
        $this->postJson('/api/invoice_status', $this->statusPayload($invoice, ['paid' => 900, 'unpaid' => 0, 'payment_method' => 1, 'status' => 0]))->assertOk();

        $response = $this->getJson('/api/invoice_status')->assertOk()
            ->assertJsonCount(1, 'complete_data')
            ->assertJsonPath('complete_data.0.last_status', 'Paid')
            ->assertJsonPath('complete_data.0.last_payment_method', 'Bank Transfer');
        $this->assertEquals(1000, $response->json('recap_data.0.total_paid'));
    }

    public function test_records_of_a_deleted_invoice_are_hidden(): void
    {
        $invoice = $this->createInvoice();
        $id = $this->postJson('/api/invoice_status', $this->statusPayload($invoice))->json('id');
        $this->deleteJson("/api/invoice/$invoice")->assertOk();

        $this->getJson('/api/invoice_status')->assertExactJson(['complete_data' => [], 'recap_data' => []]);
        $this->getJson("/api/invoice_status/$invoice")->assertNotFound();
        $this->postJson('/api/invoice_status', $this->statusPayload($invoice))->assertUnprocessable();
        $this->patchJson("/api/invoice_status/$id", ['paid' => 1])->assertNotFound();
        $this->deleteJson("/api/invoice_status/$id")->assertNotFound();
    }
}
