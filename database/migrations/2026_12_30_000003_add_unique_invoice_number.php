<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data keuangan tidak diubah otomatis: pemilik yang memutuskan nomor mana yang benar.
        $duplicates = DB::table('invoices')->select('invoice_number')
            ->groupBy('invoice_number')->havingRaw('COUNT(*) > 1')
            ->pluck('invoice_number');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(sprintf(
                '%d nomor invoice ganda (termasuk yang sudah dihapus), misalnya: %s. Perbaiki dulu, lalu jalankan migrate lagi.',
                $duplicates->count(),
                $duplicates->take(10)->implode(', '),
            ));
        }

        Schema::table('invoices', fn (Blueprint $table) => $table->unique('invoice_number'));
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->dropUnique(['invoice_number']));
    }
};
