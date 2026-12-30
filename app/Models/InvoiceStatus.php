<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInvoice;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceStatus extends Model
{
    use BelongsToInvoice;
    use HasFactory;
    use SoftDeletes;

    protected $table = 'invoice_statuses';

    protected $fillable = ['invoices_id', 'paid', 'unpaid', 'payment_method', 'status'];

    // Respons tetap berupa angka walau permintaan dikirim sebagai form.
    protected function casts(): array
    {
        return ['invoices_id' => 'integer', 'paid' => 'integer', 'unpaid' => 'integer', 'payment_method' => 'integer', 'status' => 'integer'];
    }
}
