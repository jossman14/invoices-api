<?php

namespace Tests\Feature;

use App\Models\Invoices;
use App\Models\PaymentServices;
use App\Models\WorkServices;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class InvoiceTest extends ApiTestCase
{
    /** PNG 1x1, tanpa bergantung pada ekstensi GD. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    /** Berkas sungguhan: UploadedFile::fake() menebak tipe dari nama, bukan dari isi. */
    private function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'ttd');
        $this->beforeApplicationDestroyed(fn () => is_file($path) && unlink($path));
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public static function invalidInvoices(): iterable
    {
        yield 'kosong' => [['customer' => '', 'address' => '', 'invoice_number' => '', 'date' => '', 'expire_date' => ''],
            ['customer', 'address', 'invoice_number', 'date', 'expire_date']];
        yield 'tanggal salah format' => [['date' => '01/02/2026'], ['date']];
        yield 'jatuh tempo sebelum tanggal' => [['expire_date' => '2025-12-01'], ['expire_date']];
        yield 'pelanggan bukan teks' => [['customer' => ['a']], ['customer']];
        yield 'jumlah negatif' => [['amount' => [-1, 1]], ['amount.0']];
        yield 'harga pecahan' => [['unit_price' => [10.5, 1]], ['unit_price.0']];
        yield 'harga terlalu besar' => [['unit_price' => [1_000_000_001, 1]], ['unit_price.0']];
        yield 'larik tidak sejajar' => [['amount' => [1]], ['amount']];
        yield 'jumlah hilang' => [['amount' => null], ['amount']];
        yield 'porsi di atas 100' => [['invoice_portion' => [101]], ['invoice_portion.0']];
        yield 'termin tanpa tanggal' => [['due_date' => ['']], ['due_date.0']];
        yield 'baris bukan larik' => [['description' => 'x'], ['description']];
    }

    #[DataProvider('invalidInvoices')]
    public function test_store_rejects_invalid_data_and_writes_nothing(array $overrides, array $errors): void
    {
        $this->postJson('/api/invoice', $this->invoicePayload($overrides))
            ->assertUnprocessable()->assertJsonValidationErrors($errors);

        $this->assertSame(0, Invoices::count());
        $this->assertSame(0, WorkServices::count());
        $this->assertSame(0, PaymentServices::count());
    }

    public function test_failure_midway_leaves_no_invoice_and_no_file(): void
    {
        Storage::fake('public');
        PaymentServices::creating(fn () => throw new RuntimeException('gagal di tengah'));

        $this->post('/api/invoice', $this->invoicePayload(['signature' => $this->upload('a.png', base64_decode(self::PNG))]),
            ['Accept' => 'application/json'])->assertServerError();

        $this->assertSame(0, Invoices::withTrashed()->count());
        $this->assertSame(0, WorkServices::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_line_total_is_computed_by_the_server(): void
    {
        $id = $this->createInvoice(['total' => [1, 999999]]);

        $this->assertSame([2000, 500], WorkServices::where('invoices_id', $id)->orderBy('id')->pluck('total')->all());
    }

    public function test_invoice_without_lines_is_allowed(): void
    {
        $this->postJson('/api/invoice', [
            'customer' => 'Budi', 'address' => 'Jl. 1', 'invoice_number' => 'INV-9',
            'date' => '2026-01-01', 'expire_date' => '2026-01-01',
        ])->assertOk();
    }

    public function test_invoice_number_is_unique_even_after_delete(): void
    {
        $id = $this->createInvoice();
        $this->postJson('/api/invoice', $this->invoicePayload())->assertUnprocessable()->assertJsonValidationErrors('invoice_number');

        $this->deleteJson("/api/invoice/$id")->assertOk();
        $this->postJson('/api/invoice', $this->invoicePayload())->assertUnprocessable();
    }

    public function test_unique_violation_from_a_race_is_reported_as_409(): void
    {
        $this->createInvoice();
        Route::post('/api/_race', fn () => Invoices::create([
            'customer' => 'x', 'address' => 'x', 'invoice_number' => 'INV-1',
            'date' => '2026-01-01', 'expire_date' => '2026-01-01', 'note' => '', 'signature' => '',
        ]));

        $this->postJson('/api/_race')->assertConflict()->assertExactJson(['message' => 'Resource already exists.']);
    }

    public function test_show_includes_payment_services(): void
    {
        $id = $this->createInvoice();

        $this->getJson("/api/invoice/$id")->assertOk()->assertJsonCount(1, 'payment_services');
    }

    #[DataProvider('missingIds')]
    public function test_missing_invoice_returns_404_without_internal_names(string $method, string $uri): void
    {
        $this->json($method, $uri, $this->invoicePayload())->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
    }

    public static function missingIds(): iterable
    {
        yield 'show' => ['GET', '/api/invoice/999'];
        yield 'show bukan angka' => ['GET', '/api/invoice/abc'];
        yield 'update' => ['PUT', '/api/invoice/999'];
        yield 'destroy' => ['DELETE', '/api/invoice/999'];
        yield 'create lama' => ['GET', '/api/invoice/create'];
        yield 'edit lama' => ['GET', '/api/invoice/1/edit'];
    }

    public function test_update_changes_the_invoice(): void
    {
        $id = $this->createInvoice();

        $this->putJson("/api/invoice/$id", [
            'customer' => 'Sari', 'address' => 'Jl. 2', 'invoice_number' => 'INV-1',
            'date' => '2026-01-01', 'expire_date' => '2026-03-01',
        ])->assertOk()->assertJsonPath('customer', 'Sari')->assertJsonPath('id', $id);

        $this->assertSame('2026-03-01', Invoices::find($id)->expire_date);
    }

    public function test_patch_keeps_other_fields_and_validates_dates(): void
    {
        $id = $this->createInvoice(['note' => 'catatan']);

        $this->patchJson("/api/invoice/$id", ['customer' => 'Sari'])->assertOk()
            ->assertJsonPath('note', 'catatan')->assertJsonPath('address', 'Jl. Contoh 1');
        $this->patchJson("/api/invoice/$id", ['date' => '2026-03-01'])->assertUnprocessable()->assertJsonValidationErrors('expire_date');
    }

    public function test_update_rejects_partial_put_and_taken_number(): void
    {
        $this->createInvoice();
        $id = $this->createInvoice(['invoice_number' => 'INV-2']);

        $this->putJson("/api/invoice/$id", ['customer' => 'Sari'])->assertUnprocessable()->assertJsonValidationErrors('address');
        $this->patchJson("/api/invoice/$id", ['invoice_number' => 'INV-1'])->assertUnprocessable()->assertJsonValidationErrors('invoice_number');
    }

    #[DataProvider('dangerousUploads')]
    public function test_signature_must_be_a_small_raster_image(string $name, string $content): void
    {
        Storage::fake('public');

        $this->post('/api/invoice', $this->invoicePayload(['signature' => $this->upload($name, $content)]),
            ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('signature');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public static function dangerousUploads(): iterable
    {
        yield 'skrip php' => ['ttd.php', '<?php echo 1;'];
        yield 'skrip bernama gambar' => ['ttd.png', '<?php echo 1;'];
        yield 'html' => ['ttd.html', '<script>1</script>'];
        yield 'svg' => ['ttd.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'];
        // Isi PNG sah, tetapi nama berakhiran .php.
        yield 'png bernama php' => ['ttd.php', base64_decode(self::PNG)];
        yield 'png terlalu besar' => ['ttd.png', base64_decode(self::PNG).str_repeat("\0", 2 * 1024 * 1024)];
    }

    public function test_signature_is_stored_under_a_random_name_and_kept_on_update(): void
    {
        Storage::fake('public');
        $id = $this->post('/api/invoice', $this->invoicePayload([
            'signature' => $this->upload('nama-asli.png', base64_decode(self::PNG)),
        ]), ['Accept' => 'application/json'])->assertOk()->json('id');

        $path = Invoices::find($id)->signature;
        $this->assertMatchesRegularExpression('#^images/signature/\w{40}\.png$#', $path);
        Storage::disk('public')->assertExists($path);

        $this->patchJson("/api/invoice/$id", ['customer' => 'Sari', 'signature' => $path])->assertOk()->assertJsonPath('signature', $path);
    }

    public function test_list_is_paginated(): void
    {
        foreach (range(1, 3) as $i) {
            $this->createInvoice(['invoice_number' => "INV-$i"]);
        }

        $response = $this->getJson('/api/invoice?per_page=2')->assertOk()->assertJsonCount(2)
            ->assertHeader('X-Total-Count', '3')->assertHeader('X-Per-Page', '2');
        $this->assertStringContainsString('rel="next"', $response->headers->get('Link'));
        $this->getJson('/api/invoice?per_page=2&page=2')->assertJsonCount(1)->assertJsonPath('0.invoice_number', 'INV-3');
        $this->getJson('/api/invoice?per_page=101')->assertUnprocessable();
        $this->getJson('/api/invoice?page=0')->assertUnprocessable();
    }

    public function test_list_query_count_does_not_grow_with_invoices(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/invoice')->assertOk();

            return count(DB::getQueryLog());
        };
        $this->createInvoice();
        $one = $count();
        $this->createInvoice(['invoice_number' => 'INV-2']);
        $this->createInvoice(['invoice_number' => 'INV-3']);

        $this->assertSame($one, $count());
    }
}
