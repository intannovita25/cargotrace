<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\ExternalIntegrationService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly TrackingService $trackingService,
        private readonly ExceptionService $exceptionService,
        private readonly EtaService $etaService,
        private readonly ExternalIntegrationService $externalService,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $user = $request->user();
        $query = Shipment::query()
            ->with(['customer', 'carrier', 'origin', 'destination', 'currentLocation'])
            ->withCount('openExceptions');

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $shipments = $query->filter($request->all())->paginate(10)->withQueryString();
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('continent')->orderBy('city')->get();
        $statuses = config('cargotrace.statuses');
        $continents = config('cargotrace.continents');

        return view('shipments.index', compact('shipments', 'carriers', 'locations', 'statuses', 'continents'));
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        $customers = User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('continent')->orderBy('city')->get();

        return view('shipments.create', compact('customers', 'carriers', 'locations'));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);

        $shipment = $this->shipmentService->create($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Pengiriman {$shipment->shipment_number} berhasil dibuat.");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'currentLocation',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $etaEvaluation = $this->etaService->evaluate($shipment);
        $allowedNextStatuses = config("cargotrace.transitions.{$shipment->current_status}", []);
        if (! $shipment->isTerminal()) {
            $allowedNextStatuses = array_values(array_unique(array_merge([$shipment->current_status], $allowedNextStatuses)));
        }

        $locations = Location::orderBy('continent')->orderBy('city')->get();

        $weatherTarget = $shipment->currentLocation ?? $shipment->destination ?? $shipment->origin;
        $weather = $weatherTarget
            ? $this->externalService->fetchWeather(
                $weatherTarget->latitude,
                $weatherTarget->longitude,
                "{$weatherTarget->name} ({$weatherTarget->city}, {$weatherTarget->country})"
            )
            : ['available' => false, 'message' => 'No coordinates available.'];

        return view('shipments.show', compact(
            'shipment',
            'etaEvaluation',
            'allowedNextStatuses',
            'locations',
            'weather'
        ));
    }

    public function addTracking(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('addTracking', $shipment);

        $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Event pelacakan berhasil ditambahkan ke timeline kronologis.');
    }

    public function reportException(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('manageExceptions', $shipment);

        $this->exceptionService->report($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Exception berhasil dilaporkan dan notifikasi dikirim ke pelanggan.');
    }

    public function updateException(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        $this->authorize('update', $exception);

        $this->exceptionService->updateStatus($exception, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $exception->shipment_id)
            ->with('success', 'Status exception berhasil diperbarui.');
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->delete($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', "Pengiriman {$number} berhasil diarsipkan.");
    }
}
