<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTrackController extends Controller
{
    public function index(Request $request): View
    {
        $queryNumber = trim((string) $request->input('tracking_number', ''));
        $trackedShipment = null;
        $notFound = false;

        if ($queryNumber !== '') {
            $trackedShipment = Shipment::query()
                ->with(['carrier', 'origin', 'destination', 'currentLocation', 'trackingEvents.location'])
                ->where('shipment_number', $queryNumber)
                ->orWhere('reference_number', $queryNumber)
                ->first();

            if (! $trackedShipment) {
                $notFound = true;
            }
        }

        $globalHubs = Location::query()->orderBy('continent')->get();
        $sampleShipments = Shipment::query()
            ->with(['origin', 'destination'])
            ->latest()
            ->limit(4)
            ->get();

        $globalStats = [
            'hubs' => Location::count(),
            'continents' => Location::distinct('continent')->count('continent'),
            'shipments' => Shipment::count(),
        ];

        return view('welcome', compact('trackedShipment', 'queryNumber', 'notFound', 'globalHubs', 'sampleShipments', 'globalStats'));
    }
}
