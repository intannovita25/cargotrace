<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function metrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $baseQuery = Shipment::query();

        if ($user->isCustomer()) {
            $baseQuery->where('customer_id', $user->id);
        }

        $total = (clone $baseQuery)->count();
        $inTransit = (clone $baseQuery)->whereIn('current_status', ['PICKED_UP', 'IN_TRANSIT', 'CUSTOMS', 'OUT_FOR_DELIVERY'])->count();
        $delivered = (clone $baseQuery)->where('current_status', 'DELIVERED')->count();
        $delayed = (clone $baseQuery)->where('is_delayed', true)->count();

        $openExceptions = ShipmentException::query()
            ->where('status', '!=', 'RESOLVED')
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
            ->count();

        $byStatus = (clone $baseQuery)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        $byCarrier = (clone $baseQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name', DB::raw('COUNT(*) as total'))
            ->groupBy('carriers.name')
            ->pluck('total', 'carriers.name');

        return response()->json([
            'summary' => [
                'total_shipments' => $total,
                'in_transit' => $inTransit,
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $openExceptions,
                'delay_rate_percent' => $total > 0 ? round(($delayed / $total) * 100, 1) : 0.0,
            ],
            'by_status' => $byStatus,
            'by_carrier' => $byCarrier,
        ]);
    }
}
