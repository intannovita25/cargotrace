<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;

class ExceptionController extends Controller
{
    public function __construct(private readonly ExceptionService $exceptionService)
    {
    }

    public function index(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        return response()->json([
            'shipment_number' => $shipment->shipment_number,
            'data' => $shipment->exceptions()->with(['reporter:id,name', 'resolver:id,name'])->get(),
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('manageExceptions', $shipment);

        $exception = $this->exceptionService->report($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Shipment exception logged.',
            'data' => $exception,
        ], 201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): JsonResponse
    {
        $this->authorize('update', $exception);

        $updated = $this->exceptionService->updateStatus($exception, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Exception status updated.',
            'data' => $updated,
        ]);
    }
}
