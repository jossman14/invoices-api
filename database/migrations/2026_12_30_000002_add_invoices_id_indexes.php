<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['invoice_statuses', 'work_services', 'payment_services'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->index('invoices_id'));
        }
    }

    public function down(): void
    {
        // MySQL dan MariaDB menolak membuang satu-satunya indeks milik kunci asing; biarkan sampai tabelnya dihapus.
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropIndex(['invoices_id']));
        }
    }
};
