<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly EtaService $etaService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $baseQuery = Shipment::query();

        if ($user->isCustomer()) {
            $baseQuery->where('customer_id', $user->id);
        }

        $totalShipments = (clone $baseQuery)->count();
        $inTransit = (clone $baseQuery)->whereIn('current_status', ['PICKED_UP', 'IN_TRANSIT', 'CUSTOMS', 'OUT_FOR_DELIVERY'])->count();
        $delivered = (clone $baseQuery)->where('current_status', 'DELIVERED')->count();
        $delayed = (clone $baseQuery)->where('is_delayed', true)->count();
        $onTimeRate = $totalShipments > 0 ? round((($totalShipments - $delayed) / $totalShipments) * 100, 1) : 100.0;
        $delayRate = $totalShipments > 0 ? round(($delayed / $totalShipments) * 100, 1) : 0.0;

        $openExceptions = ShipmentException::query()
            ->where('status', '!=', 'RESOLVED')
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
            ->count();

        $shipmentsWithExceptions = (clone $baseQuery)->whereHas('exceptions')->count();
        $exceptionRate = $totalShipments > 0 ? round(($shipmentsWithExceptions / $totalShipments) * 100, 1) : 0.0;

        $statusCounts = (clone $baseQuery)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        $carrierCounts = (clone $baseQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name', DB::raw('COUNT(*) as total'))
            ->groupBy('carriers.name')
            ->orderByDesc('total')
            ->pluck('total', 'carriers.name');

        $continentCounts = (clone $baseQuery)
            ->join('locations', 'shipments.destination_location_id', '=', 'locations.id')
            ->select('locations.continent', DB::raw('COUNT(*) as total'))
            ->groupBy('locations.continent')
            ->orderByDesc('total')
            ->pluck('total', 'locations.continent');

        $mapShipments = (clone $baseQuery)
            ->with(['origin', 'destination', 'currentLocation', 'carrier'])
            ->latest()
            ->limit(25)
            ->get();

        $recentExceptions = ShipmentException::query()
            ->with(['shipment', 'reporter'])
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
            ->latest('detected_at')
            ->limit(5)
            ->get();

        $thresholdHours = $this->etaService->getThresholdHours();

        return view('dashboard', compact(
            'totalShipments',
            'inTransit',
            'delivered',
            'delayed',
            'onTimeRate',
            'delayRate',
            'exceptionRate',
            'openExceptions',
            'statusCounts',
            'carrierCounts',
            'continentCounts',
            'mapShipments',
            'recentExceptions',
            'thresholdHours'
        ));
    }
}
