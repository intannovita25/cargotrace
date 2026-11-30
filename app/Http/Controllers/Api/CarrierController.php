<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $carriers = Carrier::query()
            ->when($request->filled('transport_mode'), fn ($q) => $q->where('transport_mode', $request->input('transport_mode')))
            ->orderBy('name')
            ->paginate(30);

        return response()->json($carriers);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()?->isAdmin()) {
            return response()->json(['message' => 'Only administrators can create carriers.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:carriers,code'],
            'transport_mode' => ['required', 'string', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'country' => ['required', 'string', 'max:80'],
            'contact_email' => ['nullable', 'email'],
            'tracking_url_template' => ['nullable', 'url', 'max:255'],
        ]);

        $carrier = Carrier::create($validated);
        $this->auditService->log('CARRIER_CREATED', Carrier::class, $carrier->id, null, $carrier->toArray(), $request->user());

        return response()->json([
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }
}
