<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ApiRequest extends FormRequest
{
    public const MAX_QUANTITY = 1_000_000;

    public const MAX_UNIT_PRICE = 1_000_000_000;

    /** Batas nominal (rupiah, bilangan bulat); tetap aman dibaca sebagai angka oleh klien JavaScript. */
    public const MAX_MONEY = 1_000_000_000_000_000;

    /** PATCH boleh mengirim sebagian field; POST dan PUT harus lengkap. */
    protected function presence(): array
    {
        return $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];
    }

    protected function liveInvoice(): array
    {
        return [...$this->presence(), 'integer', Rule::exists('invoices', 'id')->withoutTrashed()];
    }

    protected function integerBetween(int $max): array
    {
        return ['integer', 'min:0', "max:$max"];
    }
}
