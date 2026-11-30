<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EtaService;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly EtaService $etaService,
        private readonly ExternalIntegrationService $externalService,
    ) {
    }

    public function carriers(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->paginate(15);

        return view('admin.carriers', compact('carriers'));
    }

    public function storeCarrier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:carriers,code'],
            'transport_mode' => ['required', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'country' => ['required', 'string', 'max:80'],
            'contact_email' => ['nullable', 'email'],
        ]);

        $carrier = Carrier::create($validated);
        $this->auditService->log('CARRIER_CREATED', Carrier::class, $carrier->id, null, $carrier->toArray(), $request->user());

        return back()->with('success', "Carrier {$carrier->name} berhasil ditambahkan.");
    }

    public function locations(): View
    {
        $locations = Location::orderBy('continent')->orderBy('city')->paginate(20);
        $continents = config('cargotrace.continents');

        return view('admin.locations', compact('locations', 'continents'));
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'continent' => ['required', Rule::in(config('cargotrace.continents'))],
            'type' => ['required', 'in:PORT,AIRPORT,HUB,WAREHOUSE'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $location = Location::create($validated);
        $this->auditService->log('LOCATION_CREATED', Location::class, $location->id, null, $location->toArray(), $request->user());

        return back()->with('success', "Lokasi global {$location->name} ({$location->code}) berhasil ditambahkan.");
    }

    public function geocodeProxy(Request $request): JsonResponse
    {
        $q = (string) $request->input('q', '');

        return response()->json($this->externalService->geocode($q));
    }

    public function users(): View
    {
        $users = User::withCount('shipments')->orderBy('role')->orderBy('name')->paginate(20);

        return view('admin.users', compact('users'));
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:admin,operator,customer'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && (! $validated['is_active'] || $validated['role'] !== User::ROLE_ADMIN)) {
            return back()->withErrors(['role' => 'Anda tidak dapat menonaktifkan atau menurunkan role akun Admin yang sedang dipakai.']);
        }

        $old = $user->only(['role', 'is_active']);
        $user->update($validated);
        $this->auditService->log('USER_ROLE_UPDATED', User::class, $user->id, $old, $validated, $request->user());

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function settings(): View
    {
        $delayThresholdHours = $this->etaService->getThresholdHours();

        return view('admin.settings', compact('delayThresholdHours'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delay_threshold_hours' => ['required', 'numeric', 'min:0', 'max:168'],
        ]);

        $old = $this->etaService->getThresholdHours();
        SystemSetting::setValue(
            'delay_threshold_hours',
            (string) $validated['delay_threshold_hours'],
            'Hours beyond expected arrival before marking shipment delayed'
        );

        // Re-evaluate active shipments with updated deterministic threshold.
        Shipment::query()->chunkById(100, function ($shipments) {
            foreach ($shipments as $shipment) {
                $this->etaService->sync($shipment);
            }
        });

        $this->auditService->log(
            'SETTINGS_UPDATED',
            SystemSetting::class,
            null,
            ['delay_threshold_hours' => $old],
            ['delay_threshold_hours' => (float) $validated['delay_threshold_hours']],
            $request->user()
        );

        return back()->with('success', 'Batas toleransi keterlambatan diperbarui dan seluruh pengiriman telah dihitung ulang.');
    }

    public function auditLogs(Request $request): View
    {
        $logs = AuditLog::query()
            ->with('user:id,name,email,role')
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', '%' . $request->input('action') . '%'))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-logs', compact('logs'));
    }
}
