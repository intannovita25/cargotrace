<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lacak Pengiriman Global — CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 antialiased">
    <!-- Navbar Atas -->
    <header class="border-b border-slate-800/80 bg-slate-950/90 backdrop-blur sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between">
            <a href="{{ route('login') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-400 to-blue-600 flex items-center justify-center shadow-lg shadow-cyan-500/25">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <span class="text-lg font-extrabold tracking-tight text-white">CargoTrace</span>
                    <span class="text-xs text-cyan-400 block">Pelacakan Logistik Global</span>
                </div>
            </a>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-bold text-sm transition">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl border border-slate-700 hover:border-cyan-400 text-sm font-semibold text-slate-200 transition">Masuk</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-bold text-sm transition">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Pencarian Publik + Peta Jaringan Dunia -->
    <section class="relative overflow-hidden py-14 sm:py-20">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-cyan-900/30 via-slate-950 to-slate-950 pointer-events-none"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-6 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-cyan-500/10 border border-cyan-500/30 text-cyan-300 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Jangkauan Seluruh Dunia &bull; {{ $globalStats['hubs'] }} Pelabuhan &amp; Bandara di {{ $globalStats['continents'] }} Wilayah
                </div>
                <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-white leading-tight">
                    Lacak Kargo Global di Setiap Samudra &amp; Benua.
                </h1>
                <p class="text-slate-300 text-base sm:text-lg leading-relaxed">
                    Pantau status siklus pengiriman, deteksi keterlambatan deterministik, riwayat perjalanan kronologis, dan rute peta dunia interaktif secara terpusat.
                </p>

                <form method="GET" action="{{ route('public.track') }}" class="bg-slate-900/90 border border-slate-800 p-2 rounded-2xl flex flex-col sm:flex-row gap-2 shadow-2xl">
                    <input
                        type="text"
                        name="tracking_number"
                        value="{{ $queryNumber }}"
                        placeholder="Masukkan Nomor Pengiriman (mis. CT-2026-ASIAEU)"
                        class="flex-1 bg-transparent px-4 py-3 text-sm text-white placeholder-slate-400 focus:outline-none font-mono"
                    >
                    <button type="submit" class="px-6 py-3 rounded-xl bg-gradient-to-r from-cyan-400 to-blue-500 hover:from-cyan-300 hover:to-blue-400 text-slate-950 font-bold text-sm transition cursor-pointer">
                        Lacak Pengiriman
                    </button>
                </form>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-400">Contoh rute lintas benua:</span>
                    @foreach($sampleShipments as $sample)
                        <a href="{{ route('public.track', ['tracking_number' => $sample->shipment_number]) }}" class="px-3 py-1 rounded-lg bg-slate-900 border border-slate-700 hover:border-cyan-400 text-cyan-300 font-mono transition">
                            {{ $sample->shipment_number }} ({{ $sample->origin->code }}&rarr;{{ $sample->destination->code }})
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-3 shadow-2xl">
                    <div class="flex items-center justify-between px-2 pb-2 text-xs text-slate-400">
                        <span class="font-semibold text-slate-200">Jaringan Pelabuhan &amp; Hub Dunia (Semua Benua)</span>
                        <span>OpenStreetMap</span>
                    </div>
                    <div id="global-network-map" class="w-full h-80 sm:h-96 rounded-xl overflow-hidden"></div>
                </div>
            </div>
        </div>
    </section>

    @if($queryNumber !== '')
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12">
            @if($notFound)
                <div class="rounded-2xl border border-rose-500/30 bg-rose-950/30 p-6 text-center">
                    <p class="text-rose-300 font-semibold">Pengiriman dengan nomor <span class="font-mono">{{ $queryNumber }}</span> tidak ditemukan. Silakan coba salah satu nomor contoh di atas.</p>
                </div>
            @elseif($trackedShipment)
                <div class="rounded-2xl border border-cyan-500/30 bg-slate-900 p-6 sm:p-8 space-y-6 shadow-2xl">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-5">
                        <div>
                            <p class="text-xs uppercase tracking-wider text-cyan-400 font-semibold">Hasil Pelacakan Publik</p>
                            <h2 class="text-2xl font-extrabold font-mono text-white mt-1">{{ $trackedShipment->shipment_number }}</h2>
                            <p class="text-sm text-slate-400 mt-1">
                                {{ $trackedShipment->origin->city }}, {{ $trackedShipment->origin->country }}
                                &rarr;
                                {{ $trackedShipment->destination->city }}, {{ $trackedShipment->destination->country }}
                                &bull; Carrier: <span class="text-slate-200 font-semibold">{{ $trackedShipment->carrier->name }}</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-status-badge :value="$trackedShipment->current_status" />
                            @if($trackedShipment->is_delayed)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40">
                                    TERLAMBAT ({{ round($trackedShipment->delay_minutes / 60, 1) }} jam &bull; {{ $trackedShipment->delay_severity }})
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">TEPAT WAKTU</span>
                            @endif
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300">Riwayat Perjalanan Kronologis</h3>
                            <div class="space-y-3 border-l-2 border-cyan-500/40 pl-4">
                                @foreach($trackedShipment->trackingEvents->sortByDesc('occurred_at') as $ev)
                                    <div class="bg-slate-950/60 border border-slate-800 rounded-xl p-3.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <x-status-badge :value="$ev->status" />
                                            <span class="text-xs font-mono text-slate-400">{{ $ev->occurred_at->format('d M Y, H:i') }} UTC</span>
                                        </div>
                                        <p class="text-sm font-semibold text-white mt-2">{{ $ev->location_name }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">{{ $ev->description }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-3">Peta Rute Perjalanan</h3>
                            <div id="public-route-map" class="w-full h-72 rounded-xl overflow-hidden border border-slate-800"></div>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    @endif

    <footer class="border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
        CargoTrace — Platform Visibilitas Pengiriman Global &bull; Peta oleh &copy; OpenStreetMap contributors
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const hubs = @json($globalHubs);
            const netMap = L.map('global-network-map', { worldCopyJump: true }).setView([18, 15], 2);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(netMap);

            hubs.forEach(hub => {
                L.circleMarker([hub.latitude, hub.longitude], {
                    radius: 6,
                    fillColor: '#06b6d4',
                    color: '#0f172a',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.9
                }).addTo(netMap).bindPopup(
                    `<div class="text-xs"><strong>${hub.name} (${hub.code})</strong><br>${hub.city}, ${hub.country}<br><span class="text-slate-500">${hub.continent} &bull; ${hub.type}</span></div>`
                );
            });

            @if($trackedShipment)
            const events = @json($trackedShipment->trackingEvents->filter(fn($e) => $e->latitude && $e->longitude)->values());
            const dest = @json($trackedShipment->destination);
            const routeMap = L.map('public-route-map', { worldCopyJump: true }).setView([20, 20], 2);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(routeMap);

            const coords = [];
            events.forEach((ev, idx) => {
                const pt = [ev.latitude, ev.longitude];
                coords.push(pt);
                L.circleMarker(pt, {
                    radius: idx === events.length - 1 ? 8 : 5,
                    fillColor: idx === events.length - 1 ? '#10b981' : '#0ea5e9',
                    color: '#fff',
                    weight: 2,
                    fillOpacity: 1
                }).addTo(routeMap).bindPopup(`<strong>${ev.status}</strong><br>${ev.location_name}<br><small>${ev.description}</small>`);
            });

            if (dest) {
                L.circleMarker([dest.latitude, dest.longitude], {
                    radius: 7,
                    fillColor: '#f59e0b',
                    color: '#fff',
                    weight: 2,
                    fillOpacity: 1
                }).addTo(routeMap).bindPopup(`<strong>Tujuan: ${dest.name}</strong><br>${dest.city}, ${dest.country}`);
            }

            if (coords.length > 1) {
                L.polyline(coords, { color: '#06b6d4', weight: 3, dashArray: '6, 6' }).addTo(routeMap);
            }
            if (coords.length > 0) {
                routeMap.fitBounds(coords, { padding: [30, 30] });
            }
            @endif
        });
    </script>
</body>
</html>
