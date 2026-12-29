<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\PaymentServiceRequest;
use App\Models\PaymentServices;
use Illuminate\Http\JsonResponse;

class PaymentServicesController extends Controller
{
    public function index(ListRequest $request): JsonResponse
    {
        return $request->respond(PaymentServices::has('invoice')->orderBy('id')->paginate($request->perPage()));
    }

    public function store(PaymentServiceRequest $request): JsonResponse
    {
        // toArray() agar status tetap 200 (model baru yang dikembalikan langsung menjadi 201).
        return response()->json(PaymentServices::create($request->validated())->toArray());
    }

    /** Kontrak lama: dicari lewat nomor invoice dan mengembalikan baris pertamanya. */
    public function show(string $invoice_number): JsonResponse
    {
        return response()->json(
            PaymentServices::whereHas('invoice', fn ($query) => $query->where('invoice_number', $invoice_number))
                ->orderBy('id')
                ->firstOrFail()
        );
    }

    public function update(PaymentServiceRequest $request, string $payment_service): JsonResponse
    {
        $record = PaymentServices::has('invoice')->findOrFail($payment_service);
        $record->update($request->validated());

        return response()->json($record);
    }

    public function destroy(string $payment_service): JsonResponse
    {
        PaymentServices::has('invoice')->findOrFail($payment_service)->delete();

        return response()->json(['msg' => 'succes delete', 'callback' => 1]);
    }
}
