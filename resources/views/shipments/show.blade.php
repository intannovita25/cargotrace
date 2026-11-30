@extends('layouts.app')

@section('title', $shipment->shipment_number . ' — CargoTrace')
@section('page-title', $shipment->shipment_number)
@section('page-subtitle', $shipment->origin->city . ' (' . $shipment->origin->country . ') → ' . $shipment->destination->city . ' (' . $shipment->destination->country . ')')

@section('content')
    <!-- Ringkasan Pengiriman -->
    <div class="rounded-2xl bg-slate-950 text-white p-6 shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2.5">
                <x-status-badge :value="$shipment->current_status" />
                @if($shipment->is_delayed)
                    <span class="px-3 py-0.5 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 ring-1 ring-rose-500/40">
                        TERLAMBAT +{{ $etaEvaluation['delay_hours'] }} jam ({{ $etaEvaluation['delay_severity'] }})
                    </span>
                @else
                    <span class="px-3 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-500/40">TEPAT WAKTU</span>
                @endif
                <span class="text-xs font-mono text-slate-400">Ref: {{ $shipment->reference_number ?? '-' }}</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-extrabold">{{ $shipment->cargo_type }}</h2>
            <p class="text-xs sm:text-sm text-slate-300">
                Carrier: <span class="font-semibold text-white">{{ $shipment->carrier->name }} ({{ $shipment->carrier->transport_mode }})</span>
                &bull; Berat: <span class="font-mono">{{ number_format($shipment->total_weight_kg, 1) }} kg</span>
                &bull; Volume: <span class="font-mono">{{ number_format($shipment->total_volume_cbm, 1) }} CBM</span>
                &bull; Pelanggan: <span class="text-cyan-300">{{ $shipment->customer->name }}</span>
            </p>
        </div>

        @if(auth()->user()->canManageOperations())
            <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Arsipkan pengiriman ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/40 text-xs font-semibold transition cursor-pointer">
                    Arsipkan Pengiriman
                </button>
            </form>
        @endif
    </div>

    <!-- Peta + ETA + Cuaca -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Peta Rute &amp; Titik Lokasi Pengiriman</h3>
                <span class="text-xs text-slate-500">Posisi Terkini: {{ $shipment->currentLocation?->city ?? $shipment->origin->city }}</span>
            </div>
            <div id="shipment-detail-map" class="w-full h-80 rounded-xl border border-slate-200 overflow-hidden"></div>
        </div>

        <div class="lg:col-span-5 space-y-5">
            <!-- Aturan Deterministik ETA & Delay -->
            <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Aturan Deterministik ETA &amp; Keterlambatan</h3>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 text-slate-600">Batas: {{ $etaEvaluation['threshold_hours'] }} jam</span>
                </div>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-slate-400 block">Target Tiba (Expected)</span>
                        <span class="font-mono font-bold text-slate-900 mt-0.5 block">{{ $shipment->expected_arrival_at->format('d M Y, H:i') }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-slate-400 block">{{ $shipment->actual_arrival_at ? 'Tiba Aktual' : 'Perkiraan Tiba (ETA)' }}</span>
                        <span class="font-mono font-bold text-slate-900 mt-0.5 block">{{ ($shipment->actual_arrival_at ?? $shipment->estimated_arrival_at)?->format('d M Y, H:i') ?? 'Menunggu' }}</span>
                    </div>
                </div>
                <div class="p-3 rounded-xl {{ $etaEvaluation['is_delayed'] ? 'bg-rose-50 border border-rose-200 text-rose-800' : 'bg-emerald-50 border border-emerald-200 text-emerald-800' }} text-xs">
                    <p class="font-bold">Hasil Evaluasi Sistem:</p>
                    <p class="mt-0.5">{{ $etaEvaluation['delay_reason'] }}</p>
                </div>
            </div>

            <!-- Integrasi API Eksternal Cuaca -->
            <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-2.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Cuaca Lokasi Terkini (External API)</h3>
                    <span class="text-[11px] text-slate-400">{{ $weather['provider'] ?? 'Open-Meteo' }}</span>
                </div>
                @if(!empty($weather['available']))
                    <div class="flex items-center justify-between p-3.5 rounded-xl bg-sky-50 border border-sky-200">
                        <div>
                            <p class="text-xs font-semibold text-sky-900">{{ $weather['location'] }}</p>
                            <p class="text-lg font-extrabold text-sky-700 mt-0.5">{{ $weather['condition'] }} &bull; {{ $weather['temperature_c'] }}&deg;C</p>
                            <p class="text-[11px] text-sky-700 mt-0.5">Angin: {{ $weather['wind_speed_kmh'] }} km/j &bull; Curah Hujan: {{ $weather['precipitation_mm'] }} mm</p>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-400">{{ $weather['advisory_note'] }}</p>
                @else
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                        <p class="font-semibold">Fallback layanan cuaca aktif</p>
                        <p>{{ $weather['message'] ?? 'API cuaca eksternal sedang tidak tersedia.' }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Form Operator / Admin -->
    @if(auth()->user()->canManageOperations())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Tambah Tracking Event -->
            <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-900">Tambah Tracking Event (Historis)</h3>
                @if($shipment->isTerminal())
                    <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl p-3">
                        Pengiriman sudah berada di status terminal <strong>{{ $shipment->current_status }}</strong>. Transisi balik dicegah oleh aturan bisnis backend.
                    </p>
                @else
                    <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-500 mb-1">Status Valid Berikutnya *</label>
                                <select name="status" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                    @foreach($allowedNextStatuses as $st)
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-500 mb-1">Pelabuhan / Hub Lokasi</label>
                                <select name="location_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                    <option value="">Titik Transit Khusus</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->city }} ({{ $loc->code }}) — {{ $loc->country }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-500 mb-1">Waktu Kejadian (UTC)</label>
                                <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-500 mb-1">Perbarui ETA (Opsional)</label>
                                <input type="datetime-local" name="estimated_arrival_at" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Keterangan Event *</label>
                            <input type="text" name="description" required placeholder="mis. Lolos pemeriksaan bea cukai Rotterdam" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-sm font-semibold transition cursor-pointer">
                            Catat Event Perjalanan
                        </button>
                    </form>
                @endif
            </div>

            <!-- Laporkan Exception -->
            <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-900">Laporkan Gangguan (Exception)</h3>
                <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Jenis Exception *</label>
                            <select name="exception_type" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach(config('cargotrace.exception_types') as $exType)
                                    <option value="{{ $exType }}">{{ str_replace('_', ' ', $exType) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tingkat Keparahan *</label>
                            <select name="severity" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach(config('cargotrace.exception_severities') as $sev)
                                    <option value="{{ $sev }}">{{ $sev }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Judul Gangguan *</label>
                        <input type="text" name="title" required placeholder="mis. Pemeriksaan Dokumen Bea Cukai" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Detail Penjelasan *</label>
                        <textarea name="description" rows="2" required placeholder="Jelaskan dampak dan tindak lanjut..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold transition cursor-pointer">
                        Simpan Exception &amp; Notifikasi Pelanggan
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Timeline & Daftar Exception -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900">Timeline Perjalanan Kronologis (Historis)</h3>
            <div class="space-y-4 border-l-2 border-slate-200 pl-5">
                @foreach($shipment->trackingEvents->sortByDesc('occurred_at') as $event)
                    @php $isException = $event->event_type === 'EXCEPTION'; @endphp
                    <div class="relative rounded-xl border p-4 {{ $isException ? 'border-rose-200 bg-rose-50/70' : 'border-slate-200 bg-slate-50/60' }}">
                        <span class="absolute -left-[27px] top-5 w-3 h-3 rounded-full ring-4 ring-white {{ $isException ? 'bg-rose-500' : 'bg-cyan-500' }}"></span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <x-status-badge :value="$event->status" />
                                @if($isException)
                                    <span class="text-[11px] font-bold uppercase text-rose-700">Event Gangguan</span>
                                @endif
                            </div>
                            <span class="text-xs font-mono text-slate-500">{{ $event->occurred_at->format('d M Y, H:i') }} UTC</span>
                        </div>
                        <p class="text-sm font-bold text-slate-900 mt-2">{{ $event->location_name }}</p>
                        <p class="text-xs text-slate-600 mt-1">{{ $event->description }}</p>
                        <p class="text-[11px] text-slate-400 mt-2">Dicatat oleh: {{ $event->creator?->name ?? 'Sistem' }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-900">Daftar Exception &amp; Penyelesaian</h3>
                @forelse($shipment->exceptions as $ex)
                    <div class="p-4 rounded-xl border border-slate-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800">{{ str_replace('_', ' ', $ex->exception_type) }}</span>
                            <div class="flex items-center gap-1.5">
                                <x-status-badge :value="$ex->severity" />
                                <x-status-badge :value="$ex->status" />
                            </div>
                        </div>
                        <p class="text-sm font-semibold text-slate-900">{{ $ex->title }}</p>
                        <p class="text-xs text-slate-600">{{ $ex->description }}</p>
                        <p class="text-[11px] text-slate-400">
                            Terdeteksi: {{ $ex->detected_at->format('d M Y H:i') }}
                            @if($ex->resolved_at) &bull; Selesai: {{ $ex->resolved_at->format('d M Y H:i') }} @endif
                        </p>
                        @if($ex->resolution_notes)
                            <p class="text-xs text-emerald-700 bg-emerald-50 rounded-lg p-2">Penyelesaian: {{ $ex->resolution_notes }}</p>
                        @endif

                        @if(auth()->user()->canManageOperations() && $ex->status !== 'RESOLVED')
                            <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="pt-2 border-t border-slate-100 space-y-2">
                                @csrf
                                @method('PATCH')
                                <div class="flex gap-2">
                                    <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                        <option value="INVESTIGATING" @selected($ex->status === 'INVESTIGATING')>INVESTIGATING</option>
                                        <option value="RESOLVED">RESOLVED</option>
                                    </select>
                                    <input type="text" name="resolution_notes" placeholder="Catatan penyelesaian..." class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-500 text-center py-4">Tidak ada gangguan pada pengiriman ini.</p>
                @endforelse
            </div>

            <!-- Manifest Barang -->
            <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Daftar Barang Kargo (Shipment Items)</h3>
                @forelse($shipment->items as $item)
                    <div class="flex items-center justify-between text-xs p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div>
                            <p class="font-bold text-slate-900">{{ $item->name }}</p>
                            <p class="text-slate-500 font-mono">SKU: {{ $item->sku ?? '-' }} &bull; HS: {{ $item->hs_code ?? '-' }}</p>
                        </div>
                        <div class="text-right font-mono">
                            <p class="font-bold text-slate-900">x{{ $item->quantity }}</p>
                            <p class="text-slate-500">{{ number_format($item->weight_kg) }} kg</p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada rincian barang.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const origin = @json($shipment->origin);
    const destination = @json($shipment->destination);
    const events = @json($shipment->trackingEvents->filter(fn($e) => $e->latitude && $e->longitude)->values());

    const map = L.map('shipment-detail-map', { worldCopyJump: true }).setView([origin.latitude, origin.longitude], 3);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const points = [];
    events.forEach((ev, idx) => {
        const pt = [ev.latitude, ev.longitude];
        points.push(pt);
        const isLast = idx === events.length - 1;
        L.circleMarker(pt, {
            radius: isLast ? 9 : 5,
            fillColor: ev.event_type === 'EXCEPTION' ? '#e11d48' : (isLast ? '#10b981' : '#0284c7'),
            color: '#ffffff',
            weight: 2,
            fillOpacity: 1
        }).addTo(map).bindPopup(
            `<div class="text-xs"><strong>${ev.status}</strong><br>${ev.location_name}<br><span class="text-slate-500">${ev.occurred_at}</span><br>${ev.description}</div>`
        );
    });

    if (destination) {
        points.push([destination.latitude, destination.longitude]);
        L.circleMarker([destination.latitude, destination.longitude], {
            radius: 7,
            fillColor: '#f59e0b',
            color: '#ffffff',
            weight: 2,
            fillOpacity: 1
        }).addTo(map).bindPopup(`<div class="text-xs"><strong>Tujuan: ${destination.name} (${destination.code})</strong><br>${destination.city}, ${destination.country}</div>`);
    }

    if (points.length > 1) {
        L.polyline(points, { color: '#0284c7', weight: 3, dashArray: '6, 6' }).addTo(map);
    }
    if (points.length > 0) {
        map.fitBounds(points, { padding: [35, 35] });
    }
});
</script>
@endpush
