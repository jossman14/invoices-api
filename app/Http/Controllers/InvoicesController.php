<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoiceRequest;
use App\Http\Requests\ListRequest;
use App\Models\Invoices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class InvoicesController extends Controller
{
    public function index(ListRequest $request): JsonResponse
    {
        return $request->respond(
            Invoices::with(['workServices', 'paymentServices'])->orderBy('id')->paginate($request->perPage())
        );
    }

    public function store(InvoiceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $signature = isset($data['signature']) ? $this->storeSignature($data['signature']) : '';

        try {
            $invoice = DB::transaction(fn () => $this->createWithLines($data, $signature));
        } catch (Throwable $e) {
            if ($signature !== '') {
                Storage::disk('public')->delete($signature);
            }

            throw $e;
        }

        return response()->json($invoice);
    }

    public function show(string $invoice): JsonResponse
    {
        return response()->json(Invoices::with(['workServices', 'paymentServices'])->findOrFail($invoice));
    }

    public function update(InvoiceRequest $request, string $invoice): JsonResponse
    {
        $model = Invoices::findOrFail($invoice);
        $data = $request->safe()->except('signature');

        if (array_key_exists('note', $data)) {
            $data['note'] ??= '';
        }

        if ($file = $request->file('signature')) {
            $data['signature'] = $this->storeSignature($file);
        }

        $model->update($data);

        return response()->json($model);
    }

    public function destroy(string $invoice): JsonResponse
    {
        Invoices::findOrFail($invoice)->delete();

        // Ejaan "succes" dipertahankan: bagian dari kontrak lama.
        return response()->json(['msg' => 'succes delete', 'callback' => 1]);
    }

    private function createWithLines(array $data, string $signature): Invoices
    {
        $invoice = Invoices::create([
            ...array_intersect_key($data, array_flip(['customer', 'address', 'invoice_number', 'date', 'expire_date'])),
            'note' => $data['note'] ?? '',
            'signature' => $signature,
        ]);

        foreach ($data['description'] ?? [] as $i => $description) {
            $invoice->workServices()->create([
                'description' => $description,
                'amount' => $data['amount'][$i],
                'unit' => $data['unit'][$i] ?? '',
                'unit_price' => $data['unit_price'][$i],
                'total' => $data['amount'][$i] * $data['unit_price'][$i],
            ]);
        }

        foreach ($data['payment'] ?? [] as $i => $payment) {
            $invoice->paymentServices()->create([
                'payment' => $payment,
                'due_date' => $data['due_date'][$i],
                'invoice_portion' => $data['invoice_portion'][$i],
                'payment_amount' => $data['payment_amount'][$i],
            ]);
        }

        return $invoice;
    }

    /** Nama berkas acak dan ekstensi diturunkan dari isi, bukan dari nama kiriman klien. */
    private function storeSignature(UploadedFile $file): string
    {
        return $file->store('images/signature', 'public')
            ?: throw new RuntimeException('Gagal menyimpan tanda tangan.');
    }
}
