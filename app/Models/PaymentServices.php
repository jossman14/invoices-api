<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInvoice;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentServices extends Model
{
    use BelongsToInvoice;
    use HasFactory;
    use SoftDeletes;

    protected $table = 'payment_services';

    protected $fillable = ['invoices_id', 'payment', 'due_date', 'invoice_portion', 'payment_amount'];

    // Respons tetap berupa angka walau permintaan dikirim sebagai form.
    protected function casts(): array
    {
        return ['invoices_id' => 'integer', 'invoice_portion' => 'integer', 'payment_amount' => 'integer'];
    }
}
