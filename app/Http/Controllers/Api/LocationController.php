<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditService;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExternalIntegrationService $externalService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $locations = Location::query()
            ->when($request->filled('continent'), fn ($q) => $q->where('continent', $request->input('continent')))
            ->orderBy('continent')
            ->orderBy('city')
            ->paginate(50);

        return response()->json($locations);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()?->isAdmin()) {
            return response()->json(['message' => 'Only administrators can create locations.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'continent' => ['required', 'string', Rule::in(config('cargotrace.continents'))],
            'type' => ['required', 'string', 'in:PORT,AIRPORT,HUB,WAREHOUSE'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $location = Location::create($validated);
        $this->auditService->log('LOCATION_CREATED', Location::class, $location->id, null, $location->toArray(), $request->user());

        return response()->json([
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }

    public function geocode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        return response()->json($this->externalService->geocode($validated['q']));
    }
}
