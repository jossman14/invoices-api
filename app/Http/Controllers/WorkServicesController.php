<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\WorkServiceRequest;
use App\Models\WorkServices;
use Illuminate\Http\JsonResponse;

class WorkServicesController extends Controller
{
    public function index(ListRequest $request): JsonResponse
    {
        return $request->respond(WorkServices::has('invoice')->orderBy('id')->paginate($request->perPage()));
    }

    public function store(WorkServiceRequest $request): JsonResponse
    {
        $record = new WorkServices($request->validated());
        $this->save($record);

        return response()->json($record->toArray());
    }

    /** Kontrak lama: dicari lewat nomor invoice dan mengembalikan baris pertamanya. */
    public function show(string $invoice_number): JsonResponse
    {
        return response()->json(
            WorkServices::whereHas('invoice', fn ($query) => $query->where('invoice_number', $invoice_number))
                ->orderBy('id')
                ->firstOrFail()
        );
    }

    public function update(WorkServiceRequest $request, string $work_service): JsonResponse
    {
        $record = WorkServices::has('invoice')->findOrFail($work_service);
        $this->save($record->fill($request->validated()));

        return response()->json($record);
    }

    public function destroy(string $work_service): JsonResponse
    {
        WorkServices::has('invoice')->findOrFail($work_service)->delete();

        return response()->json(['msg' => 'succes delete', 'callback' => 1]);
    }

    private function save(WorkServices $record): void
    {
        $record->unit ??= '';
        $record->total = $record->amount * $record->unit_price;
        $record->save();
    }
}
