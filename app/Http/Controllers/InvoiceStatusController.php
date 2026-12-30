<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoiceStatusRequest;
use App\Http\Requests\ListRequest;
use App\Models\Invoices;
use App\Models\InvoiceStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class InvoiceStatusController extends Controller
{
    public function index(ListRequest $request): JsonResponse
    {
        $page = Invoices::has('statuses')->orderBy('id')->paginate($request->perPage(), ['id']);

        return $request->respond($page, $this->report($page->pluck('id')->all()));
    }

    public function store(InvoiceStatusRequest $request): JsonResponse
    {
        // toArray() agar status tetap 200 (model baru yang dikembalikan langsung menjadi 201).
        return response()->json(InvoiceStatus::create($request->validated())->toArray());
    }

    /** Parameter adalah id invoice, bukan id catatan status. */
    public function show(string $invoice_status): JsonResponse
    {
        return response()->json($this->report([Invoices::findOrFail($invoice_status)->id]));
    }

    public function update(InvoiceStatusRequest $request, string $invoice_status): JsonResponse
    {
        $record = InvoiceStatus::has('invoice')->findOrFail($invoice_status);
        $record->update($request->validated());

        return response()->json($record);
    }

    public function destroy(string $invoice_status): JsonResponse
    {
        InvoiceStatus::has('invoice')->findOrFail($invoice_status)->delete();

        return response()->json(['msg' => 'succes delete', 'callback' => 1]);
    }

    /**
     * Rekap jumlah per invoice, serta metode dan status dari catatan terbaru masing-masing.
     */
    private function report(array $invoiceIds): array
    {
        $query = fn () => InvoiceStatus::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_statuses.invoices_id')
            ->whereIn('invoices.id', $invoiceIds)
            ->orderBy('invoices.id')
            ->select('invoices.invoice_number', 'invoices.customer');

        $latest = InvoiceStatus::query()->selectRaw('MAX(id)')
            ->whereIn('invoices_id', $invoiceIds)
            ->groupBy('invoices_id');

        return [
            'complete_data' => $query()
                ->addSelect(
                    DB::raw("CASE invoice_statuses.payment_method WHEN 0 THEN 'Cash' WHEN 1 THEN 'Bank Transfer' END AS last_payment_method"),
                    DB::raw("CASE invoice_statuses.status WHEN 0 THEN 'Paid' WHEN 1 THEN 'Unpaid' WHEN 2 THEN 'Dawn Payment' WHEN 3 THEN 'Overdue payment' END AS last_status"),
                )
                ->whereIn('invoice_statuses.id', $latest)
                ->get(),
            'recap_data' => $query()
                ->addSelect(
                    DB::raw('SUM(invoice_statuses.paid) as total_paid'),
                    DB::raw('SUM(invoice_statuses.unpaid) as total_unpaid'),
                )
                ->groupBy('invoices.id', 'invoices.invoice_number', 'invoices.customer')
                ->get(),
        ];
    }
}
