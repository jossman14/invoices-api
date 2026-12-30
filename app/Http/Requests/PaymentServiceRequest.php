<?php

namespace App\Http\Requests;

class PaymentServiceRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'invoices_id' => $this->liveInvoice(),
            'payment' => [...$this->presence(), 'string', 'max:255'],
            'due_date' => [...$this->presence(), 'date_format:Y-m-d'],
            'invoice_portion' => [...$this->presence(), ...$this->integerBetween(100)],
            'payment_amount' => [...$this->presence(), ...$this->integerBetween(self::MAX_MONEY)],
        ];
    }
}
