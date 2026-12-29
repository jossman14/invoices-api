<?php

namespace App\Http\Requests;

class InvoiceStatusRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'invoices_id' => $this->liveInvoice(),
            'paid' => [...$this->presence(), ...$this->integerBetween(self::MAX_MONEY)],
            'unpaid' => [...$this->presence(), ...$this->integerBetween(self::MAX_MONEY)],
            // 0 Cash, 1 Bank Transfer
            'payment_method' => [...$this->presence(), 'integer', 'in:0,1'],
            // 0 Paid, 1 Unpaid, 2 Dawn Payment, 3 Overdue payment
            'status' => [...$this->presence(), 'integer', 'in:0,1,2,3'],
        ];
    }
}
