<?php

namespace Tests\Feature;

use App\Models\Invoices;
use App\Models\InvoiceStatus;
use App\Models\PaymentServices;
use App\Models\WorkServices;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Peningkatan dari skema lama (migrasi sampai 2022) tidak boleh mengubah atau menghilangkan data.
 */
class MigrationTest extends TestCase
{
    private function migrateLegacySchema(): void
    {
        $legacy = array_values(array_filter(
            glob(database_path('migrations/*.php')),
            fn (string $file) => basename($file) < '2023',
        ));

        Artisan::call('migrate:fresh', ['--path' => $legacy, '--realpath' => true]);
    }

    private function insertLegacyInvoice(string $number): int
    {
        $id = DB::table('invoices')->insertGetId([
            'customer' => 'Budi', 'address' => 'Jl. 1', 'invoice_number' => $number,
            'date' => '2022-06-01', 'expire_date' => '2022-07-01', 'note' => '', 'signature' => '',
        ]);
        DB::table('work_services')->insert([
            'invoices_id' => $id, 'description' => 'x', 'amount' => 2, 'unit' => 'pcs', 'unit_price' => 1000, 'total' => 2000,
        ]);

        return $id;
    }

    public function test_upgrade_keeps_data_and_adds_constraints(): void
    {
        $this->migrateLegacySchema();
        $id = $this->insertLegacyInvoice('INV-1');

        Artisan::call('migrate');

        $this->assertSame(2000, WorkServices::where('invoices_id', $id)->value('total'));
        $this->assertTrue(Schema::hasIndex('invoices', ['invoice_number'], 'unique'));
        foreach (['invoice_statuses', 'work_services', 'payment_services'] as $table) {
            $this->assertTrue(Schema::hasIndex($table, ['invoices_id']), "indeks $table");
        }
        foreach (['work_services' => ['unit_price', 'total'], 'payment_services' => ['payment_amount'], 'invoice_statuses' => ['paid', 'unpaid']] as $table => $columns) {
            $types = array_column(Schema::getColumns($table), 'type_name', 'name');
            foreach ($columns as $column) {
                // SQLite menamai semua integer "integer"; MySQL/PostgreSQL membedakan bigint.
                $this->assertContains($types[$column], ['integer', 'bigint', 'int8'], "$table.$column");
            }
        }
        $this->assertNotEmpty(Schema::getForeignKeys('work_services'));
    }

    public function test_upgrade_stops_on_duplicate_invoice_numbers_without_changing_them(): void
    {
        $this->migrateLegacySchema();
        $this->insertLegacyInvoice('INV-1');
        $this->insertLegacyInvoice('INV-1');

        $message = '';
        try {
            Artisan::call('migrate');
        } catch (RuntimeException $e) {
            $message = $e->getMessage();
        }

        $this->assertStringContainsString('nomor invoice ganda', $message);
        $this->assertStringContainsString('INV-1', $message);

        $this->assertSame(2, DB::table('invoices')->where('invoice_number', 'INV-1')->count());
    }

    public function test_all_migrations_can_be_rolled_back(): void
    {
        Artisan::call('migrate:fresh');

        Artisan::call('migrate:reset');

        foreach (['invoices', 'invoice_statuses', 'work_services', 'payment_services', 'personal_access_tokens'] as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
    }

    public function test_seeder_produces_consistent_data_without_network(): void
    {
        Artisan::call('migrate:fresh');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(20, Invoices::count());
        $this->assertSame(20, Invoices::distinct()->count('invoice_number'));
        $this->assertSame(0, Invoices::where('signature', '!=', '')->count());
        $this->assertSame(0, WorkServices::whereRaw('total != amount * unit_price')->count());
        $this->assertSame(20, InvoiceStatus::has('invoice')->count());
        $this->assertSame(20, PaymentServices::has('invoice')->count());
    }
}
