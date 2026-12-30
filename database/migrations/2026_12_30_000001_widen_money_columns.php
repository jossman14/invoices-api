<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INT bertanda hanya muat sekitar 2,1 miliar rupiah. Melebarkan ke BIGINT tidak mengubah nilai.
 * down() sengaja tidak menyempitkan kolom karena dapat memotong data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_services', function (Blueprint $table) {
            $table->bigInteger('unit_price')->change();
            $table->bigInteger('total')->change();
        });
        Schema::table('payment_services', function (Blueprint $table) {
            $table->bigInteger('payment_amount')->change();
        });
        Schema::table('invoice_statuses', function (Blueprint $table) {
            $table->bigInteger('paid')->change();
            $table->bigInteger('unpaid')->change();
        });
    }

    public function down(): void {}
};
