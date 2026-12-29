<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoices extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'invoices';

    protected $fillable = ['customer', 'address', 'invoice_number', 'date', 'expire_date', 'note', 'signature'];

    public function workServices(): HasMany
    {
        return $this->hasMany(WorkServices::class, 'invoices_id')->orderBy('id');
    }

    public function paymentServices(): HasMany
    {
        return $this->hasMany(PaymentServices::class, 'invoices_id')->orderBy('id');
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(InvoiceStatus::class, 'invoices_id');
    }
}
