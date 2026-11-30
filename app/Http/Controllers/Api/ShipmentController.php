<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\ExternalIntegrationService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService,
        private readonly ExternalIntegrationService $externalService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Shipment::class);

        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->input('per_page', 15)));

        $query = Shipment::query()
            ->with(['customer:id,name,email,company', 'carrier:id,name,code,transport_mode', 'origin', 'destination', 'currentLocation'])
            ->withCount('openExceptions');

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $shipments = $query->filter($request->all())->paginate($perPage);

        return response()->json($shipments);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $this->authorize('create', Shipment::class);

        $shipment = $this->shipmentService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Shipment created successfully.',
            'data' => $shipment,
        ], 201);
    }

    public function show(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer:id,name,email,company,country',
            'carrier',
            'origin',
            'destination',
            'currentLocation',
            'items',
            'trackingEvents.location',
            'exceptions',
        ]);

        return response()->json([
            'data' => $shipment,
            'eta_evaluation' => $this->etaService->evaluate($shipment),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('update', $shipment);

        $updated = $this->shipmentService->update($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
        ]);
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('delete', $shipment);

        $this->shipmentService->delete($shipment, $request->user());

        return response()->json([
            'message' => 'Shipment deleted successfully.',
        ]);
    }

    public function weather(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $shipment->loadMissing(['currentLocation', 'origin', 'destination']);
        $target = $shipment->currentLocation ?? $shipment->destination ?? $shipment->origin;

        if (! $target) {
            return response()->json([
                'message' => 'No location coordinates available for this shipment.',
            ], 404);
        }

        return response()->json([
            'shipment_number' => $shipment->shipment_number,
            'weather' => $this->externalService->fetchWeather(
                $target->latitude,
                $target->longitude,
                "{$target->name} ({$target->city}, {$target->country})"
            ),
        ]);
    }
}
