<?php

namespace App\Models\Concerns;

use App\Models\Invoices;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToInvoice
{
    /** Invoice yang sudah dihapus (soft delete) tidak ikut, sehingga has('invoice') menyaringnya. */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoices::class, 'invoices_id');
    }
}
