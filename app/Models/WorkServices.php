<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInvoice;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkServices extends Model
{
    use BelongsToInvoice;
    use HasFactory;
    use SoftDeletes;

    protected $table = 'work_services';

    protected $fillable = ['invoices_id', 'description', 'amount', 'unit', 'unit_price', 'total'];

    // Respons tetap berupa angka walau permintaan dikirim sebagai form.
    protected function casts(): array
    {
        return ['invoices_id' => 'integer', 'amount' => 'integer', 'unit_price' => 'integer', 'total' => 'integer'];
    }
}
