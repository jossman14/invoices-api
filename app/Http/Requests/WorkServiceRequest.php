<?php

namespace App\Http\Requests;

class WorkServiceRequest extends ApiRequest
{
    public function rules(): array
    {
        // "total" sengaja tidak diterima: dihitung server.
        return [
            'invoices_id' => $this->liveInvoice(),
            'description' => [...$this->presence(), 'string', 'max:255'],
            'amount' => [...$this->presence(), ...$this->integerBetween(self::MAX_QUANTITY)],
            'unit' => ['sometimes', 'nullable', 'string', 'max:50'],
            'unit_price' => [...$this->presence(), ...$this->integerBetween(self::MAX_UNIT_PRICE)],
        ];
    }
}
