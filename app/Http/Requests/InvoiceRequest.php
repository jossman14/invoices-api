<?php

namespace App\Http\Requests;

use App\Models\Invoices;
use Illuminate\Validation\Rule;

class InvoiceRequest extends ApiRequest
{
    private const MAX_LINES = 200;

    protected function prepareForValidation(): void
    {
        if ($this->isMethod('POST')) {
            return;
        }

        $invoice = Invoices::findOrFail($this->route('invoice'));

        // Saat PATCH hanya salah satu tanggal dikirim, bandingkan dengan tanggal yang tersimpan.
        if ($this->isMethod('PATCH') && $this->hasAny(['date', 'expire_date'])) {
            $this->mergeIfMissing(['date' => $invoice->date, 'expire_date' => $invoice->expire_date]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'customer' => [...$this->presence(), 'string', 'max:255'],
            'address' => [...$this->presence(), 'string', 'max:255'],
            'invoice_number' => [...$this->presence(), 'string', 'max:255',
                Rule::unique('invoices', 'invoice_number')->ignore($this->route('invoice'))],
            'date' => [...$this->presence(), 'date_format:Y-m-d'],
            'expire_date' => [...$this->presence(), 'date_format:Y-m-d', 'after_or_equal:date'],
            'note' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ];

        // Klien boleh mengirim balik path tanda tangan lama sebagai teks; hanya berkas yang diproses.
        if ($this->file('signature') !== null) {
            $rules['signature'] = ['file', 'image', 'mimes:png,jpg,jpeg', 'max:2048'];
        }

        return $this->isMethod('POST') ? [...$rules, ...$this->lineRules()] : $rules;
    }

    /** Baris pekerjaan dan termin dikirim sebagai larik sejajar (bentuk permintaan lama). */
    private function lineRules(): array
    {
        return [
            ...$this->parallelArrays('description', [
                'amount' => ['required', ...$this->integerBetween(self::MAX_QUANTITY)],
                'unit_price' => ['required', ...$this->integerBetween(self::MAX_UNIT_PRICE)],
            ]),
            'unit' => ['sometimes', 'array'],
            'unit.*' => ['nullable', 'string', 'max:50'],
            ...$this->parallelArrays('payment', [
                'due_date' => ['required', 'date_format:Y-m-d'],
                'invoice_portion' => ['required', ...$this->integerBetween(100)],
                'payment_amount' => ['required', ...$this->integerBetween(self::MAX_MONEY)],
            ]),
        ];
    }

    private function parallelArrays(string $key, array $companions): array
    {
        $count = count((array) $this->input($key, []));

        $rules = [
            $key => ['sometimes', 'array', 'list', 'max:'.self::MAX_LINES],
            "$key.*" => ['required', 'string', 'max:255'],
        ];

        foreach ($companions as $field => $itemRules) {
            $rules[$field] = [$count ? 'required' : 'sometimes', 'array', 'list', "size:$count"];
            $rules["$field.*"] = $itemRules;
        }

        return $rules;
    }
}
